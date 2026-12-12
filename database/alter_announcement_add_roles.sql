CREATE TABLE IF NOT EXISTS `announcement_roles` (
    `id_announcement` INT UNSIGNED NOT NULL,
    `role_id` TINYINT UNSIGNED NOT NULL,
    PRIMARY KEY (`id_announcement`, `role_id`),
    KEY `idx_announcement_roles_role` (`role_id`),
    CONSTRAINT `fk_announcement_roles_announcement`
        FOREIGN KEY (`id_announcement`) REFERENCES `announcement` (`id_announcement`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `announcement_roles` (`id_announcement`, `role_id`)
SELECT `id_announcement`, `target_role`
FROM `announcement`
WHERE `target_role` BETWEEN 1 AND 5
  AND NOT EXISTS (
      SELECT 1
      FROM `announcement_roles` AS existing_role
      WHERE existing_role.`id_announcement` = `announcement`.`id_announcement`
        AND existing_role.`role_id` = `announcement`.`target_role`
  );
