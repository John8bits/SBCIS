<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Database\Connection;
use App\Models\InterpolationRepository;
use App\Services\BoundaryService;
use App\Services\InterpolationDataService;
use App\Services\InterpolationPublicationService;
use App\Services\InterpolationPublicationPolicy;
use App\Services\InterpolationGeneratorService;
use App\Services\InterpolationResultStore;
use App\Services\AuditLogger;
use App\Services\AdminNotificationService;
use App\Support\AdminSession;
use Config\InterpolationConfig;
use InvalidArgumentException;
use Throwable;

final class InterpolationController
{
    public function data(array $query = []): array
    {
        $config = new InterpolationConfig();
        $query = $query ?: $config->systemQuery();
        $config->selection($query);
        $service = new InterpolationDataService(new BoundaryService(), $config);
        $repository = new InterpolationRepository(Connection::get());
        $before = $repository->revision();
        $result = $service->build($repository->snapshot(), $query);
        $after = $repository->revision();
        if ($before !== $after) throw new \RuntimeException('Interpolation source changed during snapshot; retry.');
        $result['source_revision'] = $after;
        return $result;
    }

    public function publication(): InterpolationPublicationService
    {
        // Generation is server-owned. The browser may request regeneration but
        // cannot provide an algorithm, measurements, legend, or surface.
        return new InterpolationPublicationService(
            fn() => $this->data(),
            new InterpolationResultStore(),
            static fn(array $input): array => (new InterpolationGeneratorService())->generate($input),
            static fn(): int => (new InterpolationRepository(Connection::get()))->revision(),
            static fn(array $input, array $output): array => (new InterpolationPublicationPolicy())->evaluate($input, $output),
            InterpolationConfig::SBC_PAUSED,
            static function (array $result): void {
                $type = $result['status'] === 'current' ? 'gis_success' : 'gis_failure';
                $eventId = 'interpolation-' . ($result['source_hash'] ?? 'unknown') . '-' .
                    ($result['last_attempt_at'] ?? gmdate('c')) . '-' . $type;
                AdminNotificationService::emit(Connection::get(), $type, $eventId,
                    $type === 'gis_success' ? 'GIS interpolation completed' : 'GIS interpolation failed',
                    $type === 'gis_success' ? 'A new GIS interpolation surface was processed successfully.' :
                        'GIS interpolation processing failed. Review the interpolation status and server log.',
                    'GIS interpolation');
            }
        );
    }

    public function json(array $query, string $method): void
    {
        header('Content-Type: application/json; charset=UTF-8');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: no-store');
        try {
            if (array_diff(array_keys($query), ['action']) || !is_string($query['action'] ?? 'result')) {
                throw new InvalidArgumentException('Unsupported interpolation parameter.');
            }
            $action = $query['action'] ?? 'result';
            if (!in_array($action, ['result', 'status', 'measurements', 'regenerate'], true)) {
                throw new InvalidArgumentException('Unsupported interpolation action.');
            }
            if ($action !== 'result') {
                if (!AdminSession::isLoggedIn()) {
                    $this->respond(['status' => 'unauthorized', 'message' => 'Sign in as an administrator.'], 401);
                    return;
                }
            }
            $allowedMethod = $action === 'regenerate' ? 'POST' : 'GET';
            if ($method !== $allowedMethod) {
                header('Allow: ' . $allowedMethod);
                $this->respond(['status' => 'invalid_selection', 'message' => 'Unsupported request method.'], 405);
                return;
            }
            if ($action === 'regenerate') {
                $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
                if (!is_string($token) || empty($_SESSION['interpolation_csrf']) ||
                    !hash_equals($_SESSION['interpolation_csrf'], $token)) {
                    $this->respond(['status' => 'forbidden', 'message' => 'Reload the admin page before retrying.'], 403);
                    return;
                }
                if ($_POST) throw new InvalidArgumentException('Generation settings are managed by the system.');
            }
            $auditAdminId = $action === 'regenerate' ? (int)($_SESSION['admin_id'] ?? 0) : 0;
            if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
            if (InterpolationConfig::SBC_PAUSED) {
                $this->respond(['status'=>'paused', 'result'=>null, 'message'=>InterpolationConfig::SBC_NOTICE]);
                return;
            }
            if ($action === 'measurements') $result = $this->data();
            elseif ($action === 'status') $result = $this->publication()->status();
            elseif ($action === 'regenerate') {
                $result = $this->publication()->regenerate();
                AuditLogger::record(Connection::get(), 'regenerate', 'interpolation_publication',
                    $result['model_revision'] ?? $result['source_revision'] ?? null,
                    ['status'=>$result['status'] ?? 'unknown'], $auditAdminId ?: null);
            }
            else $result = $this->publication()->result();
            $this->respond($result);
        } catch (InvalidArgumentException $error) {
            $this->respond(['status' => 'invalid_selection', 'message' => $error->getMessage()], 400);
        } catch (Throwable $error) {
            if ($error->getMessage() === 'Another interpolation update is running.') {
                $this->respond(['status'=>'generating', 'message'=>'Another interpolation worker is running. Refresh its status.'], 409);
                return;
            }
            error_log('Interpolation endpoint: ' . $error->getMessage());
            try {
                AdminNotificationService::emit(Connection::get(), 'gis_error',
                    'gis-endpoint-' . hash('sha256', get_class($error) . '|' . $error->getMessage()) . '-' . gmdate('Y-m-d-H'),
                    'GIS processing error', 'A GIS interpolation request could not be processed. Review the server log.',
                    'GIS interpolation endpoint');
            } catch (Throwable $notificationError) { /* Keep the original endpoint error. */ }
            $this->respond(['status' => 'system_error', 'message' => 'The interpolation service is unavailable. Please retry.'], 503);
        }
    }

    private function respond(array $data, int $status = 200): void
    {
        http_response_code($status);
        echo json_encode($data, JSON_THROW_ON_ERROR);
    }
}
