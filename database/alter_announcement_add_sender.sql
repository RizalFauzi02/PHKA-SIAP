ALTER TABLE `announcement`
    ADD COLUMN `sender` VARCHAR(150) DEFAULT NULL AFTER `title`;
