<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261210150725 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE app_user (id INT AUTO_INCREMENT NOT NULL, legacy_id INT DEFAULT NULL, email VARCHAR(180) DEFAULT NULL, name VARCHAR(255) NOT NULL, password VARCHAR(255) DEFAULT NULL, roles JSON NOT NULL, blocked TINYINT NOT NULL, registered_at DATETIME DEFAULT NULL, last_login_at DATETIME DEFAULT NULL, UNIQUE INDEX UNIQ_88BDF3E9184998FC (legacy_id), UNIQUE INDEX UNIQ_88BDF3E9E7927C74 (email), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE blocked_email (id INT AUTO_INCREMENT NOT NULL, email VARCHAR(255) NOT NULL, UNIQUE INDEX UNIQ_50D33D88E7927C74 (email), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE instrument (id INT AUTO_INCREMENT NOT NULL, legacy_id INT DEFAULT NULL, name VARCHAR(255) NOT NULL, retired TINYINT NOT NULL, UNIQUE INDEX UNIQ_3CBF69DD184998FC (legacy_id), UNIQUE INDEX UNIQ_3CBF69DD5E237E06 (name), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE level (id INT AUTO_INCREMENT NOT NULL, legacy_id INT DEFAULT NULL, name VARCHAR(255) NOT NULL, position INT NOT NULL, retired TINYINT NOT NULL, UNIQUE INDEX UNIQ_9AEACC13184998FC (legacy_id), UNIQUE INDEX UNIQ_9AEACC135E237E06 (name), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE postcode_location (id INT AUTO_INCREMENT NOT NULL, postcode VARCHAR(20) NOT NULL, latitude NUMERIC(10, 8) NOT NULL, longitude NUMERIC(11, 8) NOT NULL, UNIQUE INDEX UNIQ_5679EE9A6339A411 (postcode), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE staff_member (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(255) NOT NULL, legacy_user_ids JSON NOT NULL, user_id INT DEFAULT NULL, UNIQUE INDEX UNIQ_759948C35E237E06 (name), UNIQUE INDEX UNIQ_759948C3A76ED395 (user_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE subject (id INT AUTO_INCREMENT NOT NULL, legacy_id INT DEFAULT NULL, name VARCHAR(255) NOT NULL, retired TINYINT NOT NULL, UNIQUE INDEX UNIQ_FBCE3E7A184998FC (legacy_id), UNIQUE INDEX UNIQ_FBCE3E7A5E237E06 (name), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE tutor (id INT AUTO_INCREMENT NOT NULL, legacy_id INT DEFAULT NULL, legacy_user_id INT DEFAULT NULL, status VARCHAR(255) NOT NULL, available TINYINT NOT NULL, type VARCHAR(255) DEFAULT NULL, tutoring_experience VARCHAR(255) DEFAULT NULL, teaching_experience VARCHAR(255) DEFAULT NULL, date_of_birth DATE DEFAULT NULL, gender VARCHAR(255) DEFAULT NULL, nationality VARCHAR(255) DEFAULT NULL, country VARCHAR(255) DEFAULT NULL, phone VARCHAR(30) DEFAULT NULL, additional_postcode VARCHAR(20) DEFAULT NULL, referral_source VARCHAR(100) DEFAULT NULL, referrer_name VARCHAR(255) DEFAULT NULL, offers_face_to_face TINYINT DEFAULT NULL, offers_online TINYINT DEFAULT NULL, travels_to_students TINYINT DEFAULT NULL, transport JSON NOT NULL, face_to_face_rate_override_pence INT DEFAULT NULL, online_rate_override_pence INT DEFAULT NULL, weekly_availability JSON NOT NULL, term_availability JSON NOT NULL, qualification_type14_to16 VARCHAR(50) DEFAULT NULL, qualification_type16_to18 VARCHAR(50) DEFAULT NULL, referee_name VARCHAR(255) DEFAULT NULL, referee_type VARCHAR(100) DEFAULT NULL, referee_email VARCHAR(255) DEFAULT NULL, has_dbs_certificate TINYINT DEFAULT NULL, dbs_certificate_number VARCHAR(100) DEFAULT NULL, dbs_update_service TINYINT DEFAULT NULL, minimum_requirements_confirmed TINYINT DEFAULT NULL, preferred_platform VARCHAR(50) DEFAULT NULL, meeting_link LONGTEXT DEFAULT NULL, meeting_id VARCHAR(255) DEFAULT NULL, meeting_passcode VARCHAR(255) DEFAULT NULL, last_hours_milestone INT DEFAULT NULL, legacy_data JSON NOT NULL, address_line1 VARCHAR(255) DEFAULT NULL, address_line2 VARCHAR(255) DEFAULT NULL, address_line3 VARCHAR(255) DEFAULT NULL, address_town VARCHAR(100) DEFAULT NULL, address_county VARCHAR(100) DEFAULT NULL, address_postcode VARCHAR(20) DEFAULT NULL, user_id INT NOT NULL, UNIQUE INDEX UNIQ_99074648184998FC (legacy_id), UNIQUE INDEX UNIQ_99074648790BE58D (legacy_user_id), UNIQUE INDEX UNIQ_99074648A76ED395 (user_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE tutor_degree (id INT AUTO_INCREMENT NOT NULL, title VARCHAR(500) NOT NULL, university VARCHAR(500) NOT NULL, start_year INT DEFAULT NULL, finish_year INT DEFAULT NULL, tutor_id INT NOT NULL, INDEX IDX_821D2AB1208F64F1 (tutor_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE tutor_onboarding (id INT AUTO_INCREMENT NOT NULL, intro_call_date DATE DEFAULT NULL, intro_call_status VARCHAR(255) DEFAULT NULL, intro_call_notes LONGTEXT DEFAULT NULL, interview_type VARCHAR(50) DEFAULT NULL, meeting_date DATE DEFAULT NULL, meeting_time TIME DEFAULT NULL, meeting_location VARCHAR(255) DEFAULT NULL, meeting_notes LONGTEXT DEFAULT NULL, meeting_url VARCHAR(255) DEFAULT NULL, meeting_id VARCHAR(255) DEFAULT NULL, meeting_passcode VARCHAR(255) DEFAULT NULL, mock_lesson_status VARCHAR(255) DEFAULT NULL, mock_lesson_topic LONGTEXT DEFAULT NULL, mock_lesson_evaluation LONGTEXT DEFAULT NULL, reference_date DATE DEFAULT NULL, reference_status VARCHAR(255) DEFAULT NULL, profile_review_date DATE DEFAULT NULL, profile_review_status VARCHAR(255) DEFAULT NULL, id_check_date DATE DEFAULT NULL, id_check_status VARCHAR(255) DEFAULT NULL, dbs_check_status VARCHAR(255) DEFAULT NULL, dbs_notes LONGTEXT DEFAULT NULL, hourly_rate_date DATE DEFAULT NULL, hourly_rate_pence INT DEFAULT NULL, hourly_rate_notes LONGTEXT DEFAULT NULL, unapproved_date DATE DEFAULT NULL, unapproved_reason VARCHAR(100) DEFAULT NULL, unapproved_notes LONGTEXT DEFAULT NULL, general_note_date DATE DEFAULT NULL, general_notes LONGTEXT DEFAULT NULL, flag VARCHAR(255) NOT NULL, flag_reasons JSON NOT NULL, sen_date DATE DEFAULT NULL, sen_experience JSON NOT NULL, semh_experience JSON NOT NULL, sen_notes LONGTEXT DEFAULT NULL, contact_methods JSON NOT NULL, nickname VARCHAR(255) DEFAULT NULL, positive_feedback INT NOT NULL, neutral_feedback INT NOT NULL, negative_feedback INT NOT NULL, tutor_id INT NOT NULL, intro_call_by_id INT DEFAULT NULL, meeting_by_id INT DEFAULT NULL, mock_lesson_subject_id INT DEFAULT NULL, mock_lesson_level_id INT DEFAULT NULL, reference_by_id INT DEFAULT NULL, profile_review_by_id INT DEFAULT NULL, id_check_by_id INT DEFAULT NULL, hourly_rate_by_id INT DEFAULT NULL, unapproved_by_id INT DEFAULT NULL, general_note_by_id INT DEFAULT NULL, sen_by_id INT DEFAULT NULL, UNIQUE INDEX UNIQ_EB6D0628208F64F1 (tutor_id), INDEX IDX_EB6D062814A06E5A (intro_call_by_id), INDEX IDX_EB6D0628C2D66204 (meeting_by_id), INDEX IDX_EB6D0628D251661F (mock_lesson_subject_id), INDEX IDX_EB6D0628F3279AEE (mock_lesson_level_id), INDEX IDX_EB6D06287C464014 (reference_by_id), INDEX IDX_EB6D0628EC14D62 (profile_review_by_id), INDEX IDX_EB6D062828AFDE31 (id_check_by_id), INDEX IDX_EB6D0628CAAAB02C (hourly_rate_by_id), INDEX IDX_EB6D06281A514E61 (unapproved_by_id), INDEX IDX_EB6D0628BCC8A142 (general_note_by_id), INDEX IDX_EB6D0628FDB81FE2 (sen_by_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE tutor_qualification (id INT AUTO_INCREMENT NOT NULL, grade VARCHAR(255) NOT NULL, stage VARCHAR(255) NOT NULL, tutor_id INT NOT NULL, subject_id INT NOT NULL, INDEX IDX_A108310F208F64F1 (tutor_id), INDEX IDX_A108310F23EDC87 (subject_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE tutor_subject (id INT AUTO_INCREMENT NOT NULL, tutor_id INT NOT NULL, subject_id INT DEFAULT NULL, instrument_id INT DEFAULT NULL, INDEX IDX_933633C5208F64F1 (tutor_id), INDEX IDX_933633C523EDC87 (subject_id), INDEX IDX_933633C5CF11D9C (instrument_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE tutor_subject_level (tutor_subject_id INT NOT NULL, level_id INT NOT NULL, INDEX IDX_9D63CC0ACAF461A1 (tutor_subject_id), INDEX IDX_9D63CC0A5FB14BA7 (level_id), PRIMARY KEY (tutor_subject_id, level_id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE staff_member ADD CONSTRAINT FK_759948C3A76ED395 FOREIGN KEY (user_id) REFERENCES app_user (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE tutor ADD CONSTRAINT FK_99074648A76ED395 FOREIGN KEY (user_id) REFERENCES app_user (id)');
        $this->addSql('ALTER TABLE tutor_degree ADD CONSTRAINT FK_821D2AB1208F64F1 FOREIGN KEY (tutor_id) REFERENCES tutor (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE tutor_onboarding ADD CONSTRAINT FK_EB6D0628208F64F1 FOREIGN KEY (tutor_id) REFERENCES tutor (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE tutor_onboarding ADD CONSTRAINT FK_EB6D062814A06E5A FOREIGN KEY (intro_call_by_id) REFERENCES staff_member (id)');
        $this->addSql('ALTER TABLE tutor_onboarding ADD CONSTRAINT FK_EB6D0628C2D66204 FOREIGN KEY (meeting_by_id) REFERENCES staff_member (id)');
        $this->addSql('ALTER TABLE tutor_onboarding ADD CONSTRAINT FK_EB6D0628D251661F FOREIGN KEY (mock_lesson_subject_id) REFERENCES subject (id)');
        $this->addSql('ALTER TABLE tutor_onboarding ADD CONSTRAINT FK_EB6D0628F3279AEE FOREIGN KEY (mock_lesson_level_id) REFERENCES level (id)');
        $this->addSql('ALTER TABLE tutor_onboarding ADD CONSTRAINT FK_EB6D06287C464014 FOREIGN KEY (reference_by_id) REFERENCES staff_member (id)');
        $this->addSql('ALTER TABLE tutor_onboarding ADD CONSTRAINT FK_EB6D0628EC14D62 FOREIGN KEY (profile_review_by_id) REFERENCES staff_member (id)');
        $this->addSql('ALTER TABLE tutor_onboarding ADD CONSTRAINT FK_EB6D062828AFDE31 FOREIGN KEY (id_check_by_id) REFERENCES staff_member (id)');
        $this->addSql('ALTER TABLE tutor_onboarding ADD CONSTRAINT FK_EB6D0628CAAAB02C FOREIGN KEY (hourly_rate_by_id) REFERENCES staff_member (id)');
        $this->addSql('ALTER TABLE tutor_onboarding ADD CONSTRAINT FK_EB6D06281A514E61 FOREIGN KEY (unapproved_by_id) REFERENCES staff_member (id)');
        $this->addSql('ALTER TABLE tutor_onboarding ADD CONSTRAINT FK_EB6D0628BCC8A142 FOREIGN KEY (general_note_by_id) REFERENCES staff_member (id)');
        $this->addSql('ALTER TABLE tutor_onboarding ADD CONSTRAINT FK_EB6D0628FDB81FE2 FOREIGN KEY (sen_by_id) REFERENCES staff_member (id)');
        $this->addSql('ALTER TABLE tutor_qualification ADD CONSTRAINT FK_A108310F208F64F1 FOREIGN KEY (tutor_id) REFERENCES tutor (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE tutor_qualification ADD CONSTRAINT FK_A108310F23EDC87 FOREIGN KEY (subject_id) REFERENCES subject (id)');
        $this->addSql('ALTER TABLE tutor_subject ADD CONSTRAINT FK_933633C5208F64F1 FOREIGN KEY (tutor_id) REFERENCES tutor (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE tutor_subject ADD CONSTRAINT FK_933633C523EDC87 FOREIGN KEY (subject_id) REFERENCES subject (id)');
        $this->addSql('ALTER TABLE tutor_subject ADD CONSTRAINT FK_933633C5CF11D9C FOREIGN KEY (instrument_id) REFERENCES instrument (id)');
        $this->addSql('ALTER TABLE tutor_subject_level ADD CONSTRAINT FK_9D63CC0ACAF461A1 FOREIGN KEY (tutor_subject_id) REFERENCES tutor_subject (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE tutor_subject_level ADD CONSTRAINT FK_9D63CC0A5FB14BA7 FOREIGN KEY (level_id) REFERENCES level (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE staff_member DROP FOREIGN KEY FK_759948C3A76ED395');
        $this->addSql('ALTER TABLE tutor DROP FOREIGN KEY FK_99074648A76ED395');
        $this->addSql('ALTER TABLE tutor_degree DROP FOREIGN KEY FK_821D2AB1208F64F1');
        $this->addSql('ALTER TABLE tutor_onboarding DROP FOREIGN KEY FK_EB6D0628208F64F1');
        $this->addSql('ALTER TABLE tutor_onboarding DROP FOREIGN KEY FK_EB6D062814A06E5A');
        $this->addSql('ALTER TABLE tutor_onboarding DROP FOREIGN KEY FK_EB6D0628C2D66204');
        $this->addSql('ALTER TABLE tutor_onboarding DROP FOREIGN KEY FK_EB6D0628D251661F');
        $this->addSql('ALTER TABLE tutor_onboarding DROP FOREIGN KEY FK_EB6D0628F3279AEE');
        $this->addSql('ALTER TABLE tutor_onboarding DROP FOREIGN KEY FK_EB6D06287C464014');
        $this->addSql('ALTER TABLE tutor_onboarding DROP FOREIGN KEY FK_EB6D0628EC14D62');
        $this->addSql('ALTER TABLE tutor_onboarding DROP FOREIGN KEY FK_EB6D062828AFDE31');
        $this->addSql('ALTER TABLE tutor_onboarding DROP FOREIGN KEY FK_EB6D0628CAAAB02C');
        $this->addSql('ALTER TABLE tutor_onboarding DROP FOREIGN KEY FK_EB6D06281A514E61');
        $this->addSql('ALTER TABLE tutor_onboarding DROP FOREIGN KEY FK_EB6D0628BCC8A142');
        $this->addSql('ALTER TABLE tutor_onboarding DROP FOREIGN KEY FK_EB6D0628FDB81FE2');
        $this->addSql('ALTER TABLE tutor_qualification DROP FOREIGN KEY FK_A108310F208F64F1');
        $this->addSql('ALTER TABLE tutor_qualification DROP FOREIGN KEY FK_A108310F23EDC87');
        $this->addSql('ALTER TABLE tutor_subject DROP FOREIGN KEY FK_933633C5208F64F1');
        $this->addSql('ALTER TABLE tutor_subject DROP FOREIGN KEY FK_933633C523EDC87');
        $this->addSql('ALTER TABLE tutor_subject DROP FOREIGN KEY FK_933633C5CF11D9C');
        $this->addSql('ALTER TABLE tutor_subject_level DROP FOREIGN KEY FK_9D63CC0ACAF461A1');
        $this->addSql('ALTER TABLE tutor_subject_level DROP FOREIGN KEY FK_9D63CC0A5FB14BA7');
        $this->addSql('DROP TABLE app_user');
        $this->addSql('DROP TABLE blocked_email');
        $this->addSql('DROP TABLE instrument');
        $this->addSql('DROP TABLE level');
        $this->addSql('DROP TABLE postcode_location');
        $this->addSql('DROP TABLE staff_member');
        $this->addSql('DROP TABLE subject');
        $this->addSql('DROP TABLE tutor');
        $this->addSql('DROP TABLE tutor_degree');
        $this->addSql('DROP TABLE tutor_onboarding');
        $this->addSql('DROP TABLE tutor_qualification');
        $this->addSql('DROP TABLE tutor_subject');
        $this->addSql('DROP TABLE tutor_subject_level');
    }
}
