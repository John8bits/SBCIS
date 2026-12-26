<?php
declare(strict_types=1);

use App\Database\Connection;
use App\Models\SbcRepository;
use App\Support\AdminSession;

require_once __DIR__ . '/../../config/bootstrap.php';

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: private, no-store');
header('Cross-Origin-Resource-Policy: same-origin');
ini_set('display_errors','0');

function sbcId(mixed $value): int
{
    if ((!is_string($value) && !is_int($value)) || !ctype_digit((string)$value) || $value < 1 || $value > 4294967295) {
        throw new InvalidArgumentException('Select an existing project or borehole.');
    }
    return (int)$value;
}

function sbcUploads(array $pages): array
{
    $images = [];
    foreach ($pages as $i=>$page) {
        if (isset($page['page_id'])) continue;
        $file = $_FILES['page'.$i] ?? null;
        if (!is_array($file) || $file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name']) ||
            $file['size'] > 5242880 || !preg_match('/\.(png|jpe?g)$/iD',$file['name'])) {
            throw new InvalidArgumentException('Upload JPG or PNG pages up to 5 MB each. Check the server upload limit.');
        }
        $bytes = file_get_contents($file['tmp_name']);
        $info = @getimagesizefromstring($bytes);
        $mime = preg_match('/\.png$/iD',$file['name']) ? 'image/png' : 'image/jpeg';
        if (!function_exists('imagecreatefromstring')) throw new InvalidArgumentException('Enable PHP GD on the server to validate report images.');
        if (!$info || $info['mime'] !== $mime || $info[0]*$info[1] > 16000000 || !@imagecreatefromstring($bytes)) {
            throw new InvalidArgumentException('Choose a valid JPEG or PNG up to 16 megapixels with the matching extension.');
        }
        $images[$i] = [$mime,$bytes];
    }
    return $images;
}

try {
    $admin = AdminSession::isLoggedIn();
    $method = $_SERVER['REQUEST_METHOD'];
    $action = $_GET['action'] ?? 'map';
    if (!$admin && ($method !== 'GET' || !in_array($action,['map','image','workbook_image'],true))) {
        http_response_code(403);
        throw new InvalidArgumentException('Sign in as an administrator.');
    }
    $actor = $_SESSION['admin_id'] ?? null;
    $csrf = $_SESSION['record_csrf'] ?? null;
    session_write_close();
    $db = Connection::get();
    $repo = new SbcRepository($db);
    $db->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
    $db->beginTransaction();
    if ($method === 'GET') {
        $id = isset($_GET['borehole']) ? sbcId($_GET['borehole']) : null;
        $result = match ($action) {
            'map' => $repo->forMap(sbcId($id),$admin),
            'image' => $repo->image(sbcId($_GET['page'] ?? null),$admin,$id),
            'workbook_image' => $repo->workbookImage(sbcId($_GET['page'] ?? null),sbcId($id),$admin),
            'catalogue' => $repo->catalogue(),
            'report' => $repo->report(sbcId($_GET['project'] ?? null),$id,true),
            default => throw new InvalidArgumentException('Unknown request.')
        };
    } elseif ($method === 'POST') {
        if (!$csrf || !hash_equals($csrf,$_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')) {
            http_response_code(403);
            throw new InvalidArgumentException('Your session expired. Sign in again.');
        }
        $data = json_decode($_POST['data'] ?? '',true,16);
        if (!is_array($data)) throw new InvalidArgumentException('Check your entries and the server upload limit.');
        $project = isset($data['project']) ? sbcId($data['project']) : null;
        $target = isset($data['borehole']) ? sbcId($data['borehole']) : null;
        if ($action === 'project') {
            $result = ['project'=>$repo->createProject($data,$actor),'message'=>'Project created.'];
        } elseif ($action === 'assign') {
            $repo->assign(sbcId($target),$project,isset($data['previous']) ? sbcId($data['previous']) : null,$actor);
            $result = ['message'=>'Project association updated.'];
        } elseif (in_array($action,['save','delete'],true)) {
            if (($data['scope'] ?? '') !== ($target ? 'borehole' : 'project')) throw new InvalidArgumentException('Check recommendation applicability.');
            $uploads = $action === 'save' && is_array($data['pages'] ?? null) && count($data['pages'])<=10 ? sbcUploads($data['pages']) : [];
            $verb = $repo->save(sbcId($project),$target,$data,$uploads,$actor,$action==='delete');
            $result = ['message'=>"SBC recommendation $verb successfully."];
        } else throw new InvalidArgumentException('Unknown request.');
    } else {
        http_response_code(405);
        throw new InvalidArgumentException('Unsupported request method.');
    }
    $db->commit();
    if (in_array($action, ['image', 'workbook_image'], true)) {
        header('Content-Type: '.$result['mime']);
        header('X-Content-Type-Options: nosniff');
        header("Content-Security-Policy: default-src 'none'; sandbox");
        echo $result['image_bytes'];
    } else echo json_encode($result,JSON_THROW_ON_ERROR);
} catch (Throwable $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    $validation = $e instanceof InvalidArgumentException;
    $conflict = $e instanceof PDOException && $e->getCode() === '23000';
    if (!$validation) error_log('SBC report: '.$e->getMessage());
    if (http_response_code()<400) http_response_code($validation ? 422 : ($conflict ? 409 : 503));
    echo json_encode(['error'=>$validation ? $e->getMessage() : ($conflict ?
        'This record already exists or its project association changed. Check your selection.' :
        'Unable to load the information. Please try again.')]);
}
