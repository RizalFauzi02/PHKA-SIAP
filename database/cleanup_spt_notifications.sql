DELETE FROM `spt_notifications`
WHERE `read_at` IS NOT NULL
  AND `read_at` < DATE_SUB(NOW(), INTERVAL 7 DAY);
