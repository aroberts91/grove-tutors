/*M!999999\- enable the sandbox mode */ 

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `tz_academic_subjects` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `tz_arr` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tutor_id` int(11) DEFAULT NULL,
  `tutee_id` int(11) DEFAULT NULL,
  `first_month` int(11) DEFAULT NULL,
  `first_year` int(11) DEFAULT NULL,
  `last_month` int(11) DEFAULT NULL,
  `last_year` int(11) DEFAULT NULL,
  `subject` varchar(250) DEFAULT NULL,
  `subject2` varchar(250) DEFAULT NULL,
  `level` varchar(100) DEFAULT NULL,
  `exam_board` varchar(100) DEFAULT NULL,
  `tutor_rate` decimal(6,2) DEFAULT NULL,
  `agency_rate` decimal(6,2) DEFAULT NULL,
  `active` int(11) NOT NULL DEFAULT 1,
  `enquiry_status` int(1) DEFAULT NULL,
  `termination_reason` varchar(255) NOT NULL DEFAULT '',
  `closure_reason` varchar(255) NOT NULL,
  `notes` text DEFAULT NULL,
  `notes_tutor` text DEFAULT NULL,
  `enquiry_notes_for_tutor` text DEFAULT NULL,
  `notes_admin` text NOT NULL,
  `consultant` varchar(500) NOT NULL DEFAULT '',
  `enquiry_date` date NOT NULL,
  `response_date` date DEFAULT NULL,
  `tutor_suggestion_date` date NOT NULL,
  `priority` varchar(20) DEFAULT NULL,
  `tuition_type` text NOT NULL,
  `tuition_online_platform` varchar(200) DEFAULT NULL,
  `tuition_location` text NOT NULL,
  `tuition_frequency` varchar(250) NOT NULL,
  `hours_per_week` text DEFAULT NULL,
  `tutor_preferences` text NOT NULL,
  `tutor_preferences_gender` varchar(50) DEFAULT NULL,
  `management_task` varchar(50) NOT NULL,
  `student_availability` text NOT NULL,
  `arrangement_fee` float(11,2) NOT NULL,
  `client_feedback` int(5) DEFAULT NULL,
  `first_lesson_status` varchar(100) DEFAULT NULL,
  `first_lesson_date` date DEFAULT NULL,
  `first_lesson_start_time` time DEFAULT NULL,
  `first_lesson_finish_time` time DEFAULT NULL,
  `zoom_meeting_url` varchar(255) DEFAULT NULL,
  `zoom_meeting_id` varchar(255) DEFAULT NULL,
  `zoom_passcode` varchar(255) DEFAULT NULL,
  `termination_notification_date` date DEFAULT NULL,
  `termination_notice_period` varchar(225) DEFAULT NULL,
  `termination_notice_giver` varchar(225) DEFAULT NULL,
  `type_key_details` varchar(255) DEFAULT NULL,
  `travel_allowance` int(11) DEFAULT NULL,
  `amount_due` int(11) DEFAULT NULL,
  `payment_month` int(11) DEFAULT NULL,
  `payment_year` int(11) DEFAULT NULL,
  `paid` tinyint(1) NOT NULL DEFAULT 0,
  `tag` varchar(100) DEFAULT NULL,
  `arrangement_fee_note` varchar(40) DEFAULT NULL,
  `commission_note` varchar(50) DEFAULT NULL,
  `tuition_commitment` varchar(255) DEFAULT NULL,
  `gcse_tier` varchar(30) DEFAULT NULL,
  `paired_arrangement` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `tutor_id` (`tutor_id`),
  KEY `tutee_id` (`tutee_id`),
  CONSTRAINT `tz_arr_ibfk_1` FOREIGN KEY (`tutee_id`) REFERENCES `tz_tutees` (`id`) ON DELETE NO ACTION ON UPDATE NO ACTION,
  CONSTRAINT `tz_arr_ibfk_2` FOREIGN KEY (`tutor_id`) REFERENCES `tz_tutors` (`tutor_id`) ON DELETE NO ACTION ON UPDATE NO ACTION
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `tz_arr_consultants` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `arr_id` int(11) NOT NULL COMMENT 'Reference to tz_arr.id',
  `consultant_id` int(11) NOT NULL COMMENT 'Reference to quc7o_users.id',
  `start_month` date DEFAULT NULL COMMENT 'First month consultant is assigned (YYYY-MM-01 format)',
  `end_month` date DEFAULT NULL COMMENT 'Last month consultant is assigned (YYYY-MM-01 format). NULL means current',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_arr_id` (`arr_id`),
  KEY `idx_consultant_id` (`consultant_id`),
  KEY `idx_dates` (`start_month`,`end_month`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `tz_arr_share_job` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `arr_id` int(11) NOT NULL,
  `tutor_id` int(11) NOT NULL,
  `status` varchar(50) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NOT NULL,
  `tutor_note` text NOT NULL,
  `tutor_responded` int(1) NOT NULL,
  `uid` varchar(100) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NOT NULL,
  `job_shared_date` date NOT NULL,
  `job_remind_date` date DEFAULT NULL,
  `job_closed_date` date DEFAULT NULL,
  `total_rate` int(11) DEFAULT NULL,
  `travel_rate` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `tz_arr_share_job_ibfk_1` (`arr_id`),
  KEY `tz_arr_share_job_ibfk_2` (`tutor_id`),
  CONSTRAINT `tz_arr_share_job_ibfk_1` FOREIGN KEY (`arr_id`) REFERENCES `tz_arr` (`id`) ON DELETE NO ACTION ON UPDATE NO ACTION,
  CONSTRAINT `tz_arr_share_job_ibfk_2` FOREIGN KEY (`tutor_id`) REFERENCES `tz_tutors` (`tutor_id`) ON DELETE NO ACTION ON UPDATE NO ACTION
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `tz_arrangement_levels` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `academic` int(11) NOT NULL,
  `level_order` int(11) NOT NULL,
  UNIQUE KEY `id` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `tz_clients` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `contact_name` varchar(100) DEFAULT NULL,
  `address1` varchar(100) DEFAULT NULL,
  `address2` varchar(100) DEFAULT NULL,
  `address3` varchar(100) DEFAULT NULL,
  `town` varchar(100) DEFAULT NULL,
  `county` varchar(100) DEFAULT NULL,
  `postcode` varchar(20) DEFAULT NULL,
  `proximity_to_train_station` decimal(4,1) DEFAULT NULL,
  `telephone1` varchar(20) DEFAULT NULL,
  `telephone2` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `additional_email` varchar(500) NOT NULL DEFAULT '',
  `invoice_share_client_id` int(11) NOT NULL,
  `active` int(11) DEFAULT NULL,
  `extra` varchar(250) DEFAULT NULL,
  `first_contact_year` int(11) DEFAULT NULL,
  `client_type` varchar(100) DEFAULT NULL,
  `referral_point` varchar(500) NOT NULL DEFAULT '',
  `date` date DEFAULT NULL,
  `consultant` varchar(500) NOT NULL DEFAULT '',
  `notes_consultant` varchar(500) NOT NULL DEFAULT '',
  `difficulty_level` varchar(500) NOT NULL DEFAULT '',
  `engagement_level` varchar(500) NOT NULL DEFAULT '',
  `testimonial_requested` tinyint(1) DEFAULT NULL,
  `testimonial_received` tinyint(1) DEFAULT NULL,
  `location` varchar(500) NOT NULL DEFAULT '',
  `payment_method` varchar(50) DEFAULT NULL,
  `stripe_customer_id` varchar(50) DEFAULT NULL,
  `town_ready` text DEFAULT NULL,
  `client_type_ready` text DEFAULT NULL,
  `use_address_type` text DEFAULT NULL,
  `tuition_address1` varchar(100) DEFAULT NULL,
  `tuition_address2` varchar(100) DEFAULT NULL,
  `tuition_address3` varchar(100) DEFAULT NULL,
  `tuition_town` varchar(100) DEFAULT NULL,
  `tuition_town_ready` varchar(100) DEFAULT NULL,
  `tuition_county` varchar(100) DEFAULT NULL,
  `tuition_postcode` varchar(100) DEFAULT NULL,
  `tuition_proximity_to_train_station` decimal(4,1) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `tz_instruments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `tz_invoice_fees` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `invoice_id` int(11) DEFAULT NULL,
  `desc` varchar(200) DEFAULT NULL,
  `cost` decimal(10,2) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `invoice_id` (`invoice_id`),
  CONSTRAINT `tz_invoice_fees_ibfk_1` FOREIGN KEY (`invoice_id`) REFERENCES `tz_invoices` (`id`) ON DELETE NO ACTION ON UPDATE NO ACTION
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `tz_invoices` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `date_sent` bigint(20) DEFAULT NULL,
  `reminder_sent` bigint(20) DEFAULT NULL,
  `client_id` int(11) DEFAULT NULL,
  `sheet_month` int(11) DEFAULT NULL,
  `sheet_year` int(11) DEFAULT NULL,
  `sent` int(11) DEFAULT NULL,
  `paid` int(11) DEFAULT NULL,
  `extra_desc` varchar(200) DEFAULT NULL,
  `extra_cost` decimal(10,2) NOT NULL DEFAULT 0.00,
  `grand_total` decimal(10,2) DEFAULT NULL,
  `stripe_invoice_id` varchar(50) DEFAULT NULL,
  `manual` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `client_id` (`client_id`),
  CONSTRAINT `tz_invoices_ibfk_1` FOREIGN KEY (`client_id`) REFERENCES `tz_clients` (`id`) ON DELETE NO ACTION ON UPDATE NO ACTION
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `tz_levels` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `academic` tinyint(1) NOT NULL,
  `level_order` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `tz_postcodes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `postcode` varchar(255) NOT NULL,
  `lat` decimal(10,8) NOT NULL,
  `lng` decimal(11,8) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `tz_sessions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `session_date` bigint(20) DEFAULT NULL,
  `session_hours` int(11) DEFAULT NULL,
  `session_minutes` int(11) DEFAULT NULL,
  `arr_id` int(11) DEFAULT NULL,
  `timesheet_id` int(11) DEFAULT NULL,
  `tutor_id` int(11) DEFAULT NULL,
  `no_lesson_extra` text DEFAULT NULL,
  `subject` varchar(100) DEFAULT NULL,
  `tutor_rate` decimal(10,2) DEFAULT NULL,
  `agency_rate` decimal(10,2) DEFAULT NULL,
  `tag` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `arr_id` (`arr_id`),
  KEY `arr_id_2` (`arr_id`),
  KEY `timesheet_id` (`timesheet_id`),
  KEY `tutor_id` (`tutor_id`),
  CONSTRAINT `tz_sessions_ibfk_1` FOREIGN KEY (`arr_id`) REFERENCES `tz_arr` (`id`) ON DELETE NO ACTION ON UPDATE NO ACTION,
  CONSTRAINT `tz_sessions_ibfk_2` FOREIGN KEY (`timesheet_id`) REFERENCES `tz_timesheets` (`id`) ON DELETE NO ACTION ON UPDATE NO ACTION,
  CONSTRAINT `tz_sessions_ibfk_3` FOREIGN KEY (`tutor_id`) REFERENCES `tz_tutors` (`tutor_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `tz_spam_email` (
  `email` varchar(255) NOT NULL,
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `tz_timesheets` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `sheet_month` int(11) DEFAULT NULL,
  `sheet_year` int(11) DEFAULT NULL,
  `submitted` int(11) DEFAULT 0,
  `tutor_id` int(11) DEFAULT NULL,
  `submit_date` bigint(20) DEFAULT NULL,
  `paid` int(11) DEFAULT NULL,
  `request_edit` tinyint(1) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `tutor_id` (`tutor_id`),
  CONSTRAINT `tz_timesheets_ibfk_1` FOREIGN KEY (`tutor_id`) REFERENCES `tz_tutors` (`tutor_id`) ON DELETE NO ACTION ON UPDATE NO ACTION
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `tz_timesheets_one_lesson_reasons` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `arrangement_id` int(11) NOT NULL,
  `timesheet_id` int(11) NOT NULL,
  `reasons` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `tz_tutees` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `student_name` varchar(100) DEFAULT NULL,
  `client_id` int(11) NOT NULL,
  `dob` bigint(20) DEFAULT NULL,
  `active` int(11) DEFAULT NULL,
  `extra` varchar(500) DEFAULT NULL,
  `school` varchar(100) DEFAULT NULL,
  `school_year` int(11) DEFAULT NULL,
  `gender` varchar(255) NOT NULL DEFAULT '',
  `skype_id` varchar(500) NOT NULL DEFAULT '',
  `notes_date` date NOT NULL,
  `notes_consultant` varchar(255) NOT NULL DEFAULT '',
  `sen` text NOT NULL DEFAULT '',
  `semh` text NOT NULL DEFAULT '',
  `mobile` varchar(20) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `client_id` (`client_id`),
  CONSTRAINT `tz_tutees_ibfk_1` FOREIGN KEY (`client_id`) REFERENCES `tz_clients` (`id`) ON DELETE NO ACTION ON UPDATE NO ACTION
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `tz_tutor_comments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `arr_id` int(11) DEFAULT NULL,
  `timesheet_id` int(11) DEFAULT NULL,
  `comment` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `arr_id` (`arr_id`),
  KEY `timesheet_id` (`timesheet_id`),
  CONSTRAINT `tz_tutor_comments_ibfk_1` FOREIGN KEY (`arr_id`) REFERENCES `tz_arr` (`id`) ON DELETE NO ACTION ON UPDATE NO ACTION,
  CONSTRAINT `tz_tutor_comments_ibfk_2` FOREIGN KEY (`timesheet_id`) REFERENCES `tz_timesheets` (`id`) ON DELETE NO ACTION ON UPDATE NO ACTION
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `tz_tutor_milestones` (
  `tutor_id` int(11) NOT NULL,
  `milestone` int(11) NOT NULL,
  UNIQUE KEY `tutor_id` (`tutor_id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `tz_tutor_statuses` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `tz_tutor_types` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `tz_tutors` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `dob` bigint(20) DEFAULT NULL,
  `tutor_id` int(11) NOT NULL DEFAULT 0,
  `address1` varchar(100) DEFAULT NULL,
  `address2` varchar(100) DEFAULT NULL,
  `address3` varchar(100) DEFAULT NULL,
  `town` varchar(100) DEFAULT NULL,
  `london_tutor` varchar(10) DEFAULT NULL,
  `county` varchar(100) DEFAULT NULL,
  `postcode` varchar(100) DEFAULT NULL,
  `subjects` varchar(250) DEFAULT NULL,
  `telephone1` varchar(20) DEFAULT NULL,
  `telephone2` varchar(20) DEFAULT NULL,
  `active` int(11) DEFAULT NULL,
  `token` varchar(45) DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 0,
  `availability_status` tinyint(1) NOT NULL DEFAULT 1,
  `gender` varchar(10) DEFAULT NULL,
  `nationality` varchar(255) DEFAULT NULL,
  `country` varchar(255) DEFAULT NULL,
  `additional_location_postcode` varchar(255) DEFAULT NULL,
  `referral_point` varchar(255) DEFAULT NULL,
  `referrers_name` varchar(500) DEFAULT NULL,
  `face_to_face_tutoring` tinyint(1) DEFAULT NULL,
  `online_tuition` tinyint(1) DEFAULT NULL,
  `face_to_face_rate` decimal(6,2) DEFAULT NULL,
  `online_rate` decimal(6,2) DEFAULT NULL,
  `skype_id` varchar(255) DEFAULT NULL,
  `zoom_email` varchar(500) NOT NULL DEFAULT '',
  `travel_to_students` tinyint(1) DEFAULT NULL,
  `transport` text DEFAULT NULL,
  `tutor_type` int(11) DEFAULT NULL,
  `tutoring_experience` int(11) DEFAULT NULL,
  `teaching_experience` int(11) DEFAULT NULL,
  `weekly_availability` text DEFAULT NULL,
  `term_time_availability` text DEFAULT NULL,
  `long_time_availability` int(11) DEFAULT NULL,
  `qualification_type_1618` varchar(500) DEFAULT NULL,
  `qualification_type_1416` varchar(500) DEFAULT NULL,
  `cv_file_name` varchar(500) DEFAULT NULL,
  `ref_name` varchar(500) DEFAULT NULL,
  `ref_type` varchar(255) DEFAULT NULL,
  `ref_email` varchar(255) DEFAULT NULL,
  `driving_file_name` varchar(500) DEFAULT NULL,
  `passport_file_name` varchar(500) DEFAULT NULL,
  `dbs_file_name` varchar(500) DEFAULT NULL,
  `dbs_cert_number` varchar(255) NOT NULL,
  `dbs_check` tinyint(1) DEFAULT NULL,
  `photo_file_name` varchar(500) DEFAULT NULL,
  `cert_file_name` varchar(500) DEFAULT NULL,
  `utility_file_name_1` varchar(500) DEFAULT NULL,
  `utility_file_name_2` varchar(500) DEFAULT NULL,
  `minimum_requirements` tinyint(1) DEFAULT NULL,
  `contact_methods` text DEFAULT NULL,
  `nickname` text DEFAULT NULL,
  `dbs_update_service` tinyint(1) DEFAULT NULL,
  `preferred_platform` varchar(255) DEFAULT NULL,
  `meeting_link` text DEFAULT NULL,
  `zoom_meeting_id` varchar(255) DEFAULT NULL,
  `zoom_meeting_passcode` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`tutor_id`),
  UNIQUE KEY `id` (`id`),
  UNIQUE KEY `TutorId` (`tutor_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `tz_tutors_bank` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tutor_id` int(11) NOT NULL,
  `b_acc_name` varchar(500) NOT NULL,
  `b_bank_name` varchar(500) NOT NULL,
  `b_sort_code` varchar(500) NOT NULL,
  `b_acc_number` varchar(500) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `tz_tutors_degrees` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tutor_id` int(11) NOT NULL,
  `degree_title` varchar(500) NOT NULL,
  `university` varchar(500) NOT NULL,
  `start_year` year(4) NOT NULL,
  `finish_year` year(4) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `tz_tutors_insights` (
  `tutor_id` int(11) NOT NULL,
  `hourly_rate_date` date DEFAULT NULL,
  `hourly_rate_consultant` varchar(255) DEFAULT NULL,
  `hourly_rate_amount` float(12,2) DEFAULT NULL,
  `hourly_rate_notes` text DEFAULT NULL,
  `ref1_file_name` varchar(500) DEFAULT NULL,
  `ref2_file_name` varchar(500) DEFAULT NULL,
  `intro_call_date` date DEFAULT NULL,
  `intro_call_consultant` varchar(255) DEFAULT NULL,
  `intro_call_status` varchar(255) NOT NULL,
  `intro_call_notes` text DEFAULT NULL,
  `meeting_date` date DEFAULT NULL,
  `meeting_time` time DEFAULT NULL,
  `meeting_type` varchar(255) DEFAULT NULL,
  `meeting_consultant` varchar(255) DEFAULT NULL,
  `meeting_notes` text DEFAULT NULL,
  `zoom_meeting_url` varchar(255) DEFAULT NULL,
  `zoom_meeting_id` varchar(255) DEFAULT NULL,
  `zoom_meeting_passcode` varchar(255) DEFAULT NULL,
  `mock_date` date NOT NULL,
  `mock_type` varchar(500) NOT NULL,
  `mock_consultant` varchar(500) NOT NULL,
  `mock_status` varchar(500) NOT NULL,
  `mock_subject_id` int(11) DEFAULT NULL,
  `mock_level_id` int(11) DEFAULT NULL,
  `mock_topic` text DEFAULT NULL,
  `mock_evaluation` text DEFAULT NULL,
  `type` varchar(500) DEFAULT NULL,
  `positive_feedback` int(11) NOT NULL DEFAULT 0,
  `neutral_feedback` int(11) NOT NULL DEFAULT 0,
  `negative_feedback` int(11) NOT NULL DEFAULT 0,
  `general_date` date NOT NULL,
  `general_consultant` varchar(255) NOT NULL,
  `general_notes` text NOT NULL,
  `unapproved_status_date` date NOT NULL,
  `unapproved_status_reason` varchar(500) NOT NULL,
  `unapproved_status_consultant` varchar(500) NOT NULL,
  `unapproved_status_notes` text NOT NULL,
  `reference_date` date NOT NULL,
  `reference_consultant` varchar(500) NOT NULL,
  `reference_status` varchar(500) NOT NULL,
  `profile_review_date` date NOT NULL,
  `profile_review_consultant` varchar(500) NOT NULL,
  `profile_review_status` varchar(500) DEFAULT NULL,
  `iddbs_date` date NOT NULL,
  `iddbs_consultant` varchar(500) NOT NULL,
  `iddbs_status` varchar(500) NOT NULL DEFAULT 'Not Checked',
  `dbs_status` varchar(500) DEFAULT NULL,
  `dbs_notes` longtext DEFAULT NULL,
  `contact_methods` text DEFAULT NULL,
  `nickname` text DEFAULT NULL,
  `general_flag` tinyint(1) NOT NULL DEFAULT 0,
  `general_flag_reason` varchar(50) DEFAULT NULL,
  `sen_date` date NOT NULL,
  `sen_consultant` varchar(255) NOT NULL,
  `selected_sen` text NOT NULL,
  `selected_semh` text NOT NULL,
  `sen_notes` text NOT NULL,
  PRIMARY KEY (`tutor_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `tz_tutors_qualifications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tutor_id` int(11) NOT NULL,
  `subject_id` int(11) NOT NULL,
  `grade` varchar(255) NOT NULL,
  `type` varchar(50) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `tz_tutors_qualifications_ibfk_1` (`subject_id`),
  KEY `tutor_id` (`tutor_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `tz_tutors_subjects` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tutor_id` int(11) NOT NULL,
  `subject_id` int(11) DEFAULT NULL,
  `instrument_id` int(11) DEFAULT NULL,
  `level_id` text NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

