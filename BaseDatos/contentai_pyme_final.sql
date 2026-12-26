-- ContentAI-PYME (Grupo 07) · Esquema final y datos maestros.
-- Equivale a ejecutar las migraciones de database/migrations y CatalogSeeder. No incluye cuentas ni contraseñas.
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;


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
DROP TABLE IF EXISTS `audit_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `audit_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `action` varchar(80) NOT NULL,
  `entity_type` varchar(80) NOT NULL,
  `entity_id` bigint(20) unsigned DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `details_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`details_json`)),
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `audit_logs_user_id_action_index` (`user_id`,`action`),
  KEY `audit_logs_entity_type_entity_id_index` (`entity_type`,`entity_id`),
  CONSTRAINT `audit_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `brand_identities`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `brand_identities` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint(20) unsigned NOT NULL,
  `communication_tone` varchar(120) NOT NULL,
  `writing_style` varchar(150) NOT NULL,
  `brand_values` text NOT NULL,
  `key_terms` text DEFAULT NULL COMMENT 'Expresiones propias de la marca a priorizar',
  `restricted_terms` text DEFAULT NULL COMMENT 'Palabras o promesas que la IA debe evitar',
  `default_cta_style` varchar(200) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `brand_identities_company_id_unique` (`company_id`),
  CONSTRAINT `brand_identities_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `cache`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` int(11) NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `cache_locks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` int(11) NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_locks_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `campaigns`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `campaigns` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint(20) unsigned NOT NULL,
  `target_audience_id` bigint(20) unsigned DEFAULT NULL,
  `communication_channel_id` bigint(20) unsigned DEFAULT NULL,
  `name` varchar(180) NOT NULL,
  `objective` varchar(255) NOT NULL,
  `key_message` text NOT NULL,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `status` enum('draft','active','completed','archived') NOT NULL DEFAULT 'draft',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `campaigns_target_audience_id_foreign` (`target_audience_id`),
  KEY `campaigns_communication_channel_id_foreign` (`communication_channel_id`),
  KEY `campaigns_company_id_status_index` (`company_id`,`status`),
  CONSTRAINT `campaigns_communication_channel_id_foreign` FOREIGN KEY (`communication_channel_id`) REFERENCES `communication_channels` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `campaigns_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `campaigns_target_audience_id_foreign` FOREIGN KEY (`target_audience_id`) REFERENCES `target_audiences` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `chk_campaigns_dates` CHECK (`end_date` is null or `start_date` is null or `end_date` >= `start_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `catalog_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `catalog_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint(20) unsigned NOT NULL,
  `target_audience_id` bigint(20) unsigned DEFAULT NULL,
  `item_type` enum('product','service') NOT NULL,
  `name` varchar(180) NOT NULL,
  `category` varchar(120) NOT NULL,
  `description` text NOT NULL,
  `features` text NOT NULL,
  `benefits` text NOT NULL,
  `restricted_terms` text DEFAULT NULL,
  `price_reference` varchar(100) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `catalog_items_target_audience_id_foreign` (`target_audience_id`),
  KEY `catalog_items_company_id_item_type_index` (`company_id`,`item_type`),
  CONSTRAINT `catalog_items_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `catalog_items_target_audience_id_foreign` FOREIGN KEY (`target_audience_id`) REFERENCES `target_audiences` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `communication_channels`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `communication_channels` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(50) NOT NULL,
  `name` varchar(100) NOT NULL,
  `max_length_chars` int(10) unsigned DEFAULT NULL,
  `formatting_guidelines` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `communication_channels_code_unique` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `companies`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `companies` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL COMMENT 'Gestor PYME propietario',
  `business_name` varchar(180) NOT NULL COMMENT 'Razón social o nombre comercial',
  `tax_id` varchar(20) DEFAULT NULL COMMENT 'RUC opcional',
  `economic_sector` varchar(120) NOT NULL COMMENT 'Actividad económica',
  `business_description` text NOT NULL COMMENT 'Giro del negocio',
  `value_proposition` text NOT NULL COMMENT 'Propuesta de valor y diferenciadores',
  `location` varchar(150) DEFAULT NULL,
  `website_url` varchar(255) DEFAULT NULL,
  `is_synthetic` tinyint(1) NOT NULL DEFAULT 0 COMMENT '1 = caso sintético (empresa ficticia)',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `companies_user_id_foreign` (`user_id`),
  KEY `companies_economic_sector_index` (`economic_sector`),
  CONSTRAINT `companies_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `content_evaluations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `content_evaluations` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `content_version_id` bigint(20) unsigned NOT NULL,
  `evaluator_user_id` bigint(20) unsigned NOT NULL,
  `brand_alignment_score` tinyint(3) unsigned NOT NULL,
  `audience_relevance_score` tinyint(3) unsigned NOT NULL,
  `commercial_clarity_score` tinyint(3) unsigned NOT NULL,
  `cta_effectiveness_score` tinyint(3) unsigned NOT NULL,
  `overall_score` decimal(3,2) NOT NULL,
  `requires_manual_correction` tinyint(1) NOT NULL DEFAULT 0,
  `perceived_utility` enum('useful','partially_useful','not_useful') NOT NULL DEFAULT 'useful',
  `qualitative_feedback` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `content_evaluations_content_version_id_evaluator_user_id_unique` (`content_version_id`,`evaluator_user_id`),
  KEY `content_evaluations_evaluator_user_id_foreign` (`evaluator_user_id`),
  CONSTRAINT `content_evaluations_content_version_id_foreign` FOREIGN KEY (`content_version_id`) REFERENCES `content_versions` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `content_evaluations_evaluator_user_id_foreign` FOREIGN KEY (`evaluator_user_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `chk_eval_scores` CHECK (`brand_alignment_score` between 1 and 5 and `audience_relevance_score` between 1 and 5 and `commercial_clarity_score` between 1 and 5 and `cta_effectiveness_score` between 1 and 5),
  CONSTRAINT `chk_eval_overall` CHECK (`overall_score` between 1 and 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `content_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `content_requests` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `content_type_id` bigint(20) unsigned NOT NULL,
  `catalog_item_id` bigint(20) unsigned DEFAULT NULL,
  `campaign_id` bigint(20) unsigned DEFAULT NULL,
  `target_audience_id` bigint(20) unsigned DEFAULT NULL,
  `communication_channel_id` bigint(20) unsigned DEFAULT NULL,
  `experiment_case_code` varchar(50) DEFAULT NULL COMMENT 'Agrupa las tres estrategias de un mismo caso',
  `prompt_strategy` enum('baseline_generic','structured_template','contextualized_pyme') NOT NULL DEFAULT 'contextualized_pyme',
  `user_instruction` text NOT NULL,
  `compiled_context_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL COMMENT 'Snapshot del contexto inyectado' CHECK (json_valid(`compiled_context_json`)),
  `final_prompt_sent` longtext NOT NULL COMMENT 'Prompt completo enviado (sin claves)',
  `llm_provider` varchar(60) NOT NULL DEFAULT 'google_gemini',
  `llm_model` varchar(80) NOT NULL,
  `temperature` decimal(3,2) NOT NULL DEFAULT 0.70,
  `response_time_ms` int(10) unsigned DEFAULT NULL,
  `prompt_tokens` int(10) unsigned DEFAULT NULL,
  `completion_tokens` int(10) unsigned DEFAULT NULL,
  `status` enum('pending','completed','failed') NOT NULL DEFAULT 'pending',
  `error_message` varchar(500) DEFAULT NULL COMMENT 'Motivo del fallo (sin datos sensibles)',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `content_requests_user_id_foreign` (`user_id`),
  KEY `content_requests_content_type_id_foreign` (`content_type_id`),
  KEY `content_requests_catalog_item_id_foreign` (`catalog_item_id`),
  KEY `content_requests_campaign_id_foreign` (`campaign_id`),
  KEY `content_requests_target_audience_id_foreign` (`target_audience_id`),
  KEY `content_requests_communication_channel_id_foreign` (`communication_channel_id`),
  KEY `content_requests_company_id_prompt_strategy_index` (`company_id`,`prompt_strategy`),
  KEY `content_requests_experiment_case_code_index` (`experiment_case_code`),
  CONSTRAINT `content_requests_campaign_id_foreign` FOREIGN KEY (`campaign_id`) REFERENCES `campaigns` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `content_requests_catalog_item_id_foreign` FOREIGN KEY (`catalog_item_id`) REFERENCES `catalog_items` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `content_requests_communication_channel_id_foreign` FOREIGN KEY (`communication_channel_id`) REFERENCES `communication_channels` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `content_requests_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `content_requests_content_type_id_foreign` FOREIGN KEY (`content_type_id`) REFERENCES `content_types` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `content_requests_target_audience_id_foreign` FOREIGN KEY (`target_audience_id`) REFERENCES `target_audiences` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `content_requests_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `chk_requests_temperature` CHECK (`temperature` between 0 and 2)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `content_types`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `content_types` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `slug` varchar(60) NOT NULL,
  `name` varchar(120) NOT NULL,
  `description` varchar(255) NOT NULL,
  `expected_structure` text NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `content_types_slug_unique` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `content_versions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `content_versions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `content_request_id` bigint(20) unsigned NOT NULL,
  `version_number` int(10) unsigned NOT NULL DEFAULT 1,
  `origin` enum('ai_generated','user_edited','simulated') NOT NULL DEFAULT 'ai_generated',
  `generated_title` varchar(255) DEFAULT NULL,
  `content_body` longtext NOT NULL,
  `call_to_action` varchar(255) DEFAULT NULL,
  `hashtags_or_keywords` varchar(255) DEFAULT NULL,
  `review_status` enum('generated','under_review','modified','approved','discarded') NOT NULL DEFAULT 'generated',
  `edit_distance_ratio` decimal(5,4) DEFAULT 0.0000,
  `reviewed_by` bigint(20) unsigned DEFAULT NULL,
  `review_notes` text DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `content_versions_content_request_id_version_number_unique` (`content_request_id`,`version_number`),
  KEY `content_versions_reviewed_by_foreign` (`reviewed_by`),
  KEY `content_versions_review_status_index` (`review_status`),
  CONSTRAINT `content_versions_content_request_id_foreign` FOREIGN KEY (`content_request_id`) REFERENCES `content_requests` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `content_versions_reviewed_by_foreign` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `chk_versions_edit_ratio` CHECK (`edit_distance_ratio` is null or `edit_distance_ratio` between 0 and 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `failed_jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `failed_jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) NOT NULL,
  `connection` text NOT NULL,
  `queue` text NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `job_batches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `job_batches` (
  `id` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `total_jobs` int(11) NOT NULL,
  `pending_jobs` int(11) NOT NULL,
  `failed_jobs` int(11) NOT NULL,
  `failed_job_ids` longtext NOT NULL,
  `options` mediumtext DEFAULT NULL,
  `cancelled_at` int(11) DEFAULT NULL,
  `created_at` int(11) NOT NULL,
  `finished_at` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` tinyint(3) unsigned NOT NULL,
  `reserved_at` int(10) unsigned DEFAULT NULL,
  `available_at` int(10) unsigned NOT NULL,
  `created_at` int(10) unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `migrations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `personal_access_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `personal_access_tokens` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tokenable_type` varchar(255) NOT NULL,
  `tokenable_id` bigint(20) unsigned NOT NULL,
  `name` text NOT NULL,
  `token` varchar(64) NOT NULL,
  `abilities` text DEFAULT NULL,
  `last_used_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `personal_access_tokens_token_unique` (`token`),
  KEY `personal_access_tokens_tokenable_type_tokenable_id_index` (`tokenable_type`,`tokenable_id`),
  KEY `personal_access_tokens_expires_at_index` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `roles` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `slug` varchar(50) NOT NULL COMMENT 'admin, pyme_manager, content_creator, evaluator',
  `name` varchar(100) NOT NULL COMMENT 'Nombre visible del rol',
  `description` varchar(255) DEFAULT NULL COMMENT 'Alcance de permisos del rol',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `roles_slug_unique` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `sessions` (
  `id` varchar(255) NOT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `payload` longtext NOT NULL,
  `last_activity` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `target_audiences`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `target_audiences` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint(20) unsigned NOT NULL,
  `segment_name` varchar(150) NOT NULL,
  `customer_type` enum('B2C','B2B','B2G','MIXED') NOT NULL DEFAULT 'B2C',
  `demographic_profile` text NOT NULL,
  `needs_and_pain_points` text NOT NULL,
  `buying_motivations` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `target_audiences_company_id_foreign` (`company_id`),
  CONSTRAINT `target_audiences_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `role_id` bigint(20) unsigned NOT NULL,
  `company_id` bigint(20) unsigned DEFAULT NULL COMMENT 'Empresa del colaborador (content_creator)',
  `name` varchar(150) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL COMMENT 'Hash bcrypt gestionado por Laravel',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`),
  KEY `users_role_id_foreign` (`role_id`),
  KEY `users_company_id_foreign` (`company_id`),
  CONSTRAINT `users_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `users_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'0001_01_01_000000_create_users_table',1);
INSERT INTO `migrations` VALUES (2,'0001_01_01_000001_create_cache_table',1);
INSERT INTO `migrations` VALUES (3,'0001_01_01_000002_create_jobs_table',1);
INSERT INTO `migrations` VALUES (4,'2026_11_01_000100_create_company_profile_tables',1);
INSERT INTO `migrations` VALUES (5,'2026_11_01_000200_create_content_tables',1);
INSERT INTO `migrations` VALUES (6,'2026_12_26_000100_create_personal_access_tokens_table',1);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;

/*!40000 ALTER TABLE `roles` DISABLE KEYS */;
INSERT INTO `roles` VALUES (1,'admin','Administrador','Gestión global de usuarios, roles, catálogos maestros, parámetros de IA y auditoría.','2026-12-25 22:57:12','2026-12-25 22:57:12');
INSERT INTO `roles` VALUES (2,'pyme_manager','Gestor PYME','Administración del perfil digital de la empresa, productos, servicios, campañas y aprobación de contenido.','2026-12-25 22:57:12','2026-12-25 22:57:12');
INSERT INTO `roles` VALUES (3,'content_creator','Creador de Contenido','Generación asistida por IA, edición y versionamiento de piezas comerciales.','2026-12-25 22:57:12','2026-12-25 22:57:12');
INSERT INTO `roles` VALUES (4,'evaluator','Evaluador / Investigador','Evaluación comparativa entre prompts genéricos y contextualizados para el componente de investigación.','2026-12-25 22:57:12','2026-12-25 22:57:12');
/*!40000 ALTER TABLE `roles` ENABLE KEYS */;

/*!40000 ALTER TABLE `communication_channels` DISABLE KEYS */;
INSERT INTO `communication_channels` VALUES (1,'instagram','Instagram (Feed / Reels Copy)',2200,'Gancho inicial en primera línea, beneficios en viñetas breves, llamado a la acción y 5 a 8 hashtags relevantes.','2026-12-25 22:57:12','2026-12-25 22:57:12');
INSERT INTO `communication_channels` VALUES (2,'facebook','Facebook Comercial',1500,'Tono conversacional y cercano, enfoque en beneficios prácticos, enlace o contacto directo por mensaje.','2026-12-25 22:57:12','2026-12-25 22:57:12');
INSERT INTO `communication_channels` VALUES (3,'linkedin','LinkedIn Corporativo / B2B',3000,'Tono profesional y consultivo, énfasis en propuesta de valor, eficiencia y resultados empresariales.','2026-12-25 22:57:12','2026-12-25 22:57:12');
INSERT INTO `communication_channels` VALUES (4,'whatsapp_business','WhatsApp Business / Difusión',600,'Mensaje breve, directo, personalizado, con oferta clara y respuesta rápida.','2026-12-25 22:57:12','2026-12-25 22:57:12');
INSERT INTO `communication_channels` VALUES (5,'email_marketing','Correo Comercial (Email)',4000,'Línea de asunto atractiva, saludo personalizado, problema, solución, propuesta de valor y CTA único.','2026-12-25 22:57:12','2026-12-25 22:57:12');
INSERT INTO `communication_channels` VALUES (6,'web_landing','Página Web / Landing Page',5000,'Estructura jerárquica con H1 persuasivo, subtítulo de propuesta de valor, bloques de beneficios, prueba social y CTA.','2026-12-25 22:57:12','2026-12-25 22:57:12');
/*!40000 ALTER TABLE `communication_channels` ENABLE KEYS */;

/*!40000 ALTER TABLE `content_types` DISABLE KEYS */;
INSERT INTO `content_types` VALUES (1,'social_media_post','Publicaciones para redes sociales','Piezas dinámicas para redes sociales adaptadas al canal y público objetivo.','Título/Gancho + Cuerpo persuasivo + Llamado a la acción + Hashtags','2026-12-25 22:57:12','2026-12-25 22:57:12');
INSERT INTO `content_types` VALUES (2,'product_description','Descripciones de productos','Fichas comerciales orientadas a destacar características técnicas y beneficios del producto.','Nombre comercial + Resumen atractivo + Características + Beneficios clave + CTA','2026-12-25 22:57:12','2026-12-25 22:57:12');
INSERT INTO `content_types` VALUES (3,'service_description','Descripciones de servicios','Presentación detallada de servicios profesionales o técnicos ofrecidos por la PYME.','Título del servicio + Problema que resuelve + Alcance/Metodología + Beneficios + CTA','2026-12-25 22:57:12','2026-12-25 22:57:12');
INSERT INTO `content_types` VALUES (4,'ad_copy','Anuncios publicitarios','Textos cortos de alta conversión para pauta digital en buscadores o redes sociales.','Titular principal + Texto primario + Descripción corta + Botón CTA','2026-12-25 22:57:12','2026-12-25 22:57:12');
INSERT INTO `content_types` VALUES (5,'commercial_email','Correos comerciales','Secuencias o correos de prospección, promoción y fidelización de clientes.','Asunto + Preheader + Saludo + Cuerpo comercial + Cierre con CTA','2026-12-25 22:57:12','2026-12-25 22:57:12');
INSERT INTO `content_types` VALUES (6,'blog_article','Artículos','Contenido informativo o educativo de valor vinculado al giro de negocio de la PYME.','Título SEO + Introducción + Subtemas desarrollados + Conclusión + CTA comercial','2026-12-25 22:57:12','2026-12-25 22:57:12');
INSERT INTO `content_types` VALUES (7,'promotional_message','Mensajes promocionales','Textos breves para ofertas de temporada, descuentos o lanzamientos.','Encabezado de oferta + Beneficio/Descuento + Vigencia + Llamada a la acción','2026-12-25 22:57:12','2026-12-25 22:57:12');
INSERT INTO `content_types` VALUES (8,'website_copy','Textos para páginas web','Secciones institucionales (Quiénes somos, Propuesta de valor, Servicios) para el sitio web.','Encabezado de sección + Párrafo de propuesta de valor + Bloques secundarios','2026-12-25 22:57:12','2026-12-25 22:57:12');
INSERT INTO `content_types` VALUES (9,'landing_page','Landing pages','Estructura completa de página de aterrizaje enfocada en conversión de leads o ventas.','Hero Title + Subtítulo + Problema + Solución/Beneficios + Garantía + Formulario/CTA','2026-12-25 22:57:12','2026-12-25 22:57:12');
INSERT INTO `content_types` VALUES (10,'call_to_action','Llamados a la acción','Variaciones de cierres persuasivos (CTA) según etapa de compra y canal.','Lista de llamadas a la acción directas orientadas a clic, contacto o compra','2026-12-25 22:57:12','2026-12-25 22:57:12');
INSERT INTO `content_types` VALUES (11,'campaign_ideas','Ideas para campañas','Propuestas estratégicas de campañas comerciales alineadas a los productos/servicios de la PYME.','Concepto creativo + Objetivo + Público meta + Canales sugeridos + Piezas clave','2026-12-25 22:57:12','2026-12-25 22:57:12');
/*!40000 ALTER TABLE `content_types` ENABLE KEYS */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;


SET FOREIGN_KEY_CHECKS = 1;
