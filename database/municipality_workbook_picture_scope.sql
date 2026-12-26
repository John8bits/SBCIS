-- Apply once on existing databases that already have municipality_workbook_images.
ALTER TABLE municipality_workbook_images ADD COLUMN related_groups JSON NULL;
