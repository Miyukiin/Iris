<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * A migration is a versioned change to the database structure. CodeIgniter
 * remembers which ones have run, so each runs exactly once per database.
 *
 * This one is written in plain SQL because CodeIgniter's table builder cannot
 * express CHECK constraints (rules that the database itself enforces).
 *
 * To change the structure later, add a NEW migration file. Never edit this one
 * after it has run on real data.
 */
class CreateIrisTables extends Migration
{
    public function up()
    {
        // Every table has these. deleted_at is what makes "soft delete" work:
        // a deleted row keeps its data and only gets a date in this column.
        $timestamps = 'created_at DATETIME NULL, updated_at DATETIME NULL, deleted_at DATETIME NULL';
        $options    = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';

        $this->db->query("CREATE TABLE users (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            email VARCHAR(190) NOT NULL UNIQUE,
            password_hash VARCHAR(255) NOT NULL,
            display_name VARCHAR(100) NOT NULL,
            role ENUM('admin','user') NOT NULL DEFAULT 'user',
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            last_login_at DATETIME NULL,
            {$timestamps}
        ) {$options}");

        $this->db->query("CREATE TABLE invitations (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            invited_by INT UNSIGNED NOT NULL,
            email VARCHAR(190) NOT NULL,
            label VARCHAR(100) NULL,
            token_hash CHAR(64) NOT NULL UNIQUE,
            expires_at DATETIME NOT NULL,
            accepted_at DATETIME NULL,
            {$timestamps},
            INDEX (email),
            CONSTRAINT fk_invitations_user FOREIGN KEY (invited_by) REFERENCES users (id)
        ) {$options}");

        $this->db->query("CREATE TABLE password_resets (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id INT UNSIGNED NOT NULL,
            created_by INT UNSIGNED NOT NULL,
            token_hash CHAR(64) NOT NULL UNIQUE,
            expires_at DATETIME NOT NULL,
            used_at DATETIME NULL,
            {$timestamps},
            CONSTRAINT fk_resets_user FOREIGN KEY (user_id) REFERENCES users (id),
            CONSTRAINT fk_resets_creator FOREIGN KEY (created_by) REFERENCES users (id)
        ) {$options}");

        $this->db->query("CREATE TABLE records (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id INT UNSIGNED NOT NULL,
            visit_date DATE NOT NULL,
            clinic VARCHAR(150) NULL,
            doctor VARCHAR(150) NULL,
            notes TEXT NULL,
            next_exam_due DATE NULL,
            {$timestamps},
            INDEX (user_id, visit_date),
            CONSTRAINT fk_records_user FOREIGN KEY (user_id) REFERENCES users (id)
        ) {$options}");

        $this->db->query("CREATE TABLE prescription_lines (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            record_id INT UNSIGNED NOT NULL,
            lens_type ENUM('glasses','contacts') NOT NULL DEFAULT 'glasses',
            eye ENUM('OD','OS') NOT NULL,
            sphere DECIMAL(4,2) NULL,
            cylinder DECIMAL(4,2) NULL,
            axis SMALLINT NULL,
            add_power DECIMAL(4,2) NULL,
            prism DECIMAL(4,2) NULL,
            base ENUM('up','down','in','out') NULL,
            pd DECIMAL(4,1) NULL,
            base_curve DECIMAL(4,2) NULL,
            diameter DECIMAL(4,2) NULL,
            brand VARCHAR(100) NULL,
            {$timestamps},
            CONSTRAINT chk_axis CHECK (axis BETWEEN 0 AND 180),
            CONSTRAINT chk_quarter_steps CHECK (
                MOD(sphere * 100, 25) = 0 AND MOD(cylinder * 100, 25) = 0 AND MOD(add_power * 100, 25) = 0
            ),
            CONSTRAINT fk_lines_record FOREIGN KEY (record_id) REFERENCES records (id)
        ) {$options}");

        $this->db->query("CREATE TABLE eyewear (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            record_id INT UNSIGNED NOT NULL,
            type ENUM('glasses','contacts') NOT NULL,
            brand_model VARCHAR(150) NULL,
            purchase_date DATE NULL,
            shop VARCHAR(150) NULL,
            cost DECIMAL(10,2) NULL,
            {$timestamps},
            CONSTRAINT fk_eyewear_record FOREIGN KEY (record_id) REFERENCES records (id)
        ) {$options}");

        $this->db->query("CREATE TABLE attachments (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            record_id INT UNSIGNED NOT NULL,
            original_name VARCHAR(255) NOT NULL,
            stored_path VARCHAR(255) NOT NULL,
            mime_type VARCHAR(100) NOT NULL,
            size INT UNSIGNED NOT NULL,
            {$timestamps},
            CONSTRAINT fk_attachments_record FOREIGN KEY (record_id) REFERENCES records (id)
        ) {$options}");
    }

    public function down()
    {
        // Children first, otherwise the foreign keys refuse.
        foreach (['attachments', 'eyewear', 'prescription_lines', 'records', 'password_resets', 'invitations', 'users'] as $table) {
            $this->forge->dropTable($table, true);
        }
    }
}
