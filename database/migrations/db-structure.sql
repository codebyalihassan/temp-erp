-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Dec 09, 2026 at 10:18 AM
-- Server version: 10.11.20-MariaDB-cll-lve
-- PHP Version: 8.4.28

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `erp-print247`
--

-- --------------------------------------------------------

--
-- Table structure for table `accounts`
--

CREATE TABLE `accounts` (
  `id` int(10) UNSIGNED NOT NULL,
  `bank_name` varchar(255) DEFAULT NULL,
  `account_holder` varchar(255) DEFAULT NULL,
  `account_number` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `activity_logs`
--

CREATE TABLE `activity_logs` (
  `id` int(10) UNSIGNED NOT NULL,
  `ip_address` varchar(200) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `username` varchar(200) DEFAULT NULL,
  `longitude` varchar(200) DEFAULT NULL,
  `latitude` varchar(200) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `status` varchar(200) DEFAULT NULL,
  `comment` varchar(300) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `additional_charges`
--

CREATE TABLE `additional_charges` (
  `id` int(11) NOT NULL,
  `press_size_id` int(11) NOT NULL,
  `charge_type` varchar(100) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `additional_tags_quote`
--

CREATE TABLE `additional_tags_quote` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(200) DEFAULT NULL,
  `color` varchar(50) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `class` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `admin_settings`
--

CREATE TABLE `admin_settings` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(200) DEFAULT NULL,
  `status` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ai_groups`
--

CREATE TABLE `ai_groups` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `phone` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `group_id` varchar(550) DEFAULT NULL,
  `token` text DEFAULT NULL,
  `group_name` varchar(255) NOT NULL,
  `agent_number` varchar(255) DEFAULT NULL,
  `agent_id` int(11) DEFAULT NULL,
  `type` varchar(255) NOT NULL DEFAULT 'support'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `all_apps`
--

CREATE TABLE `all_apps` (
  `id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `all_exhibitions`
--

CREATE TABLE `all_exhibitions` (
  `id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `api_tokens`
--

CREATE TABLE `api_tokens` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `token` varchar(355) NOT NULL,
  `expires_at` timestamp NULL DEFAULT NULL COMMENT 'Access token expiry (1 day)',
  `last_used_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `approve_customer_orders`
--

CREATE TABLE `approve_customer_orders` (
  `id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `area_reports`
--

CREATE TABLE `area_reports` (
  `id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `artwork_approvals`
--

CREATE TABLE `artwork_approvals` (
  `id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `artwork_request_logs`
--

CREATE TABLE `artwork_request_logs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `artwork_id` bigint(20) UNSIGNED DEFAULT NULL,
  `artwork_ref` varchar(255) DEFAULT NULL,
  `image_url` varchar(255) DEFAULT NULL,
  `extracted_text` text DEFAULT NULL,
  `words_count` int(11) NOT NULL DEFAULT 0,
  `spell_errors_count` int(11) NOT NULL DEFAULT 0,
  `grammar_errors_count` int(11) NOT NULL DEFAULT 0,
  `sentences_count` int(11) NOT NULL DEFAULT 0,
  `status` varchar(255) NOT NULL DEFAULT 'success',
  `error_message` text DEFAULT NULL,
  `request_data` text DEFAULT NULL,
  `ip_address` varchar(255) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `artwork_signature_agreements`
--

CREATE TABLE `artwork_signature_agreements` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `public_id` char(64) NOT NULL,
  `agreement_key` char(64) NOT NULL,
  `pdf_id` bigint(20) UNSIGNED NOT NULL,
  `proof_version` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `provider` varchar(50) NOT NULL DEFAULT 'zoho_sign',
  `status` varchar(40) NOT NULL,
  `source_url` text NOT NULL,
  `source_sha256` char(64) NOT NULL,
  `snapshot_sha256` char(64) NOT NULL,
  `source_path` varchar(255) NOT NULL,
  `approval_certificate_path` varchar(255) NOT NULL,
  `signed_document_path` varchar(255) DEFAULT NULL,
  `completion_certificate_path` varchar(255) DEFAULT NULL,
  `spec_snapshot` longtext NOT NULL,
  `signer_name` varchar(255) NOT NULL,
  `signer_email` varchar(255) NOT NULL,
  `provider_request_id` varchar(255) DEFAULT NULL,
  `provider_action_id` varchar(255) DEFAULT NULL,
  `provider_document_ids` longtext DEFAULT NULL,
  `provider_status` varchar(255) DEFAULT NULL,
  `provider_payload` longtext DEFAULT NULL,
  `approval_log_id` bigint(20) UNSIGNED DEFAULT NULL,
  `initiated_ip` varchar(45) DEFAULT NULL,
  `initiated_user_agent` varchar(500) DEFAULT NULL,
  `retry_count` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `failure_code` varchar(255) DEFAULT NULL,
  `failure_message` text DEFAULT NULL,
  `decline_reason` text DEFAULT NULL,
  `submitted_at` timestamp NULL DEFAULT NULL,
  `viewed_at` timestamp NULL DEFAULT NULL,
  `signed_at` timestamp NULL DEFAULT NULL,
  `completed_at` timestamp NULL DEFAULT NULL,
  `declined_at` timestamp NULL DEFAULT NULL,
  `cancelled_at` timestamp NULL DEFAULT NULL,
  `expired_at` timestamp NULL DEFAULT NULL,
  `last_webhook_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `assign_users`
--

CREATE TABLE `assign_users` (
  `id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `attribute_options`
--

CREATE TABLE `attribute_options` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(255) DEFAULT NULL,
  `attr_id` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `unit` int(11) DEFAULT NULL,
  `price` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `audits`
--

CREATE TABLE `audits` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_type` varchar(191) DEFAULT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `event` varchar(191) DEFAULT NULL,
  `auditable_type` varchar(191) NOT NULL,
  `auditable_id` bigint(20) UNSIGNED NOT NULL,
  `old_values` longtext DEFAULT NULL,
  `new_values` longtext DEFAULT NULL,
  `url` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `latitude` varchar(50) DEFAULT NULL,
  `longitude` varchar(50) DEFAULT NULL,
  `user_agent` varchar(191) DEFAULT NULL,
  `tags` varchar(191) DEFAULT NULL,
  `send_notification` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `audit_backups`
--

CREATE TABLE `audit_backups` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_type` varchar(191) DEFAULT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `event` varchar(191) DEFAULT NULL,
  `auditable_type` varchar(191) NOT NULL,
  `auditable_id` bigint(20) UNSIGNED NOT NULL,
  `old_values` longtext DEFAULT NULL,
  `new_values` longtext DEFAULT NULL,
  `url` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(191) DEFAULT NULL,
  `tags` varchar(191) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `send_notification` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `banks`
--

CREATE TABLE `banks` (
  `id` int(10) UNSIGNED NOT NULL,
  `account_title` varchar(255) DEFAULT NULL,
  `account_number` varchar(255) DEFAULT NULL,
  `routing_number_ach` varchar(255) DEFAULT NULL,
  `routing_number_wire` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `name` varchar(255) DEFAULT NULL,
  `active` int(11) DEFAULT 1,
  `address` varchar(255) DEFAULT NULL,
  `company_id` int(11) DEFAULT NULL,
  `for_new_customer` int(11) NOT NULL DEFAULT 1,
  `department` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `base_prices`
--

CREATE TABLE `base_prices` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `base_price_name` varchar(191) NOT NULL,
  `p_id` varchar(191) NOT NULL,
  `price` float NOT NULL,
  `unit` varchar(191) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `from` int(11) NOT NULL,
  `to` int(11) NOT NULL,
  `type` varchar(200) DEFAULT NULL,
  `e_comm_discount` varchar(200) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `base_prices_old`
--

CREATE TABLE `base_prices_old` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `base_price_name` varchar(191) NOT NULL,
  `p_id` varchar(191) NOT NULL,
  `price` float NOT NULL,
  `unit` varchar(191) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `from` int(11) NOT NULL,
  `to` int(11) NOT NULL,
  `type` varchar(200) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `base_price_parents`
--

CREATE TABLE `base_price_parents` (
  `id` int(10) UNSIGNED NOT NULL,
  `start` varchar(200) DEFAULT NULL,
  `end` varchar(200) DEFAULT NULL,
  `type` varchar(200) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `biotech_base_prices`
--

CREATE TABLE `biotech_base_prices` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `base_price_name` varchar(191) NOT NULL,
  `type` varchar(191) NOT NULL,
  `price` float NOT NULL,
  `unit` varchar(191) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `machine_name` int(11) DEFAULT NULL,
  `display_name` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `biotech_board_pattern_finishes_syncs`
--

CREATE TABLE `biotech_board_pattern_finishes_syncs` (
  `id` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `biotech_sync_employees`
--

CREATE TABLE `biotech_sync_employees` (
  `id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `box_details`
--

CREATE TABLE `box_details` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(200) DEFAULT NULL,
  `file_type` varchar(200) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `box_sizes`
--

CREATE TABLE `box_sizes` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(500) DEFAULT NULL,
  `length` double DEFAULT NULL,
  `width` double DEFAULT NULL,
  `height` double DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `business_companies`
--

CREATE TABLE `business_companies` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `phone_no` varchar(255) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `direct_no` varchar(255) DEFAULT NULL,
  `website` varchar(255) DEFAULT NULL,
  `domain` varchar(255) DEFAULT NULL,
  `logo` varchar(255) DEFAULT NULL,
  `usa_member_logo` varchar(255) DEFAULT NULL,
  `bbb_member_logo` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `production_flow_system_id` varchar(255) DEFAULT NULL,
  `odoo_company_id` int(11) DEFAULT NULL,
  `odoo_payment_journal_id` int(11) DEFAULT NULL,
  `odoo_invoices_journal_id` int(11) DEFAULT NULL,
  `logo_white` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `cad_parents`
--

CREATE TABLE `cad_parents` (
  `id` int(10) UNSIGNED NOT NULL,
  `customer_id` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `calculate_mylors`
--

CREATE TABLE `calculate_mylors` (
  `id` int(10) UNSIGNED NOT NULL,
  `order_id` int(11) DEFAULT NULL,
  `order_ref` varchar(200) DEFAULT NULL,
  `weight` varchar(200) DEFAULT NULL,
  `total_rate_in_rmb` varchar(200) DEFAULT NULL,
  `total_rate_in_kg` varchar(200) DEFAULT NULL,
  `total_rate` varchar(200) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `type` int(200) DEFAULT NULL,
  `combination_id` int(11) DEFAULT NULL,
  `range_id` int(11) DEFAULT NULL,
  `production_date` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `calendar_holidays`
--

CREATE TABLE `calendar_holidays` (
  `id` int(10) UNSIGNED NOT NULL,
  `month` int(11) DEFAULT NULL,
  `year` int(11) DEFAULT NULL,
  `holidays_dates` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(10) UNSIGNED NOT NULL,
  `parent_id` int(10) UNSIGNED DEFAULT NULL,
  `order` int(11) NOT NULL DEFAULT 1,
  `name` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `changing_invoices`
--

CREATE TABLE `changing_invoices` (
  `id` int(11) NOT NULL,
  `invoice_id` int(11) DEFAULT NULL,
  `data` longtext NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL,
  `status` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `chat_app_device_tokens`
--

CREATE TABLE `chat_app_device_tokens` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `token` longtext DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `chat_mylar_costs`
--

CREATE TABLE `chat_mylar_costs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `chat_id` varchar(100) DEFAULT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `product_id` int(10) UNSIGNED DEFAULT NULL,
  `material_id` int(10) UNSIGNED DEFAULT NULL,
  `dimensions` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`dimensions`)),
  `micron` decimal(10,2) DEFAULT NULL,
  `qty` int(10) UNSIGNED DEFAULT NULL,
  `no_of_sku` int(10) UNSIGNED DEFAULT NULL,
  `finishing_ids` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`finishing_ids`)),
  `zipper` varchar(80) DEFAULT NULL,
  `shipment_service_id` int(10) UNSIGNED DEFAULT NULL,
  `weight_kg` decimal(14,4) DEFAULT NULL,
  `shipment_weight_kg` decimal(14,4) DEFAULT NULL,
  `unit_cost` decimal(14,4) DEFAULT NULL,
  `shipment_cost` decimal(14,4) DEFAULT NULL,
  `unit_cost_with_shipment` decimal(14,4) DEFAULT NULL,
  `premium_percent` decimal(8,2) DEFAULT NULL,
  `final_unit_cost` decimal(14,4) DEFAULT NULL,
  `total_price` decimal(14,2) DEFAULT NULL,
  `request_payload` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`request_payload`)),
  `ai_payload` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`ai_payload`)),
  `response_payload` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`response_payload`)),
  `response_status` smallint(5) UNSIGNED DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `check_processing_requires`
--

CREATE TABLE `check_processing_requires` (
  `id` int(10) UNSIGNED NOT NULL,
  `area` varchar(20) DEFAULT NULL,
  `old_area` varchar(20) DEFAULT NULL,
  `sku_qty1` varchar(100) DEFAULT NULL,
  `sku_qty2` varchar(100) DEFAULT NULL,
  `sku_qty3` varchar(100) DEFAULT NULL,
  `old_sku_qty1` varchar(100) DEFAULT NULL,
  `old_sku_qty2` varchar(100) DEFAULT NULL,
  `old_sku_qty3` varchar(100) DEFAULT NULL,
  `no_of_color` varchar(20) DEFAULT NULL,
  `old_no_of_color` varchar(20) DEFAULT NULL,
  `no_of_sku` varchar(20) DEFAULT NULL,
  `old_no_sku` varchar(20) DEFAULT NULL,
  `board_id` varchar(20) DEFAULT NULL,
  `old_board_id` varchar(20) DEFAULT NULL,
  `all_finishing` longtext DEFAULT NULL,
  `old_all_finishing` longtext DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `query_id` int(11) DEFAULT NULL,
  `detail_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `china_ai_unit_cost_api_logs`
--

CREATE TABLE `china_ai_unit_cost_api_logs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(500) DEFAULT NULL,
  `product_id` int(10) UNSIGNED DEFAULT NULL,
  `material_id` int(10) UNSIGNED DEFAULT NULL,
  `quantity` bigint(20) UNSIGNED DEFAULT NULL,
  `final_unit_cost` decimal(14,4) DEFAULT NULL,
  `query_id` bigint(20) UNSIGNED DEFAULT NULL,
  `query_detail_id` bigint(20) UNSIGNED DEFAULT NULL,
  `query_error` text DEFAULT NULL,
  `request_payload` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`request_payload`)),
  `ai_payload` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`ai_payload`)),
  `calculation` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`calculation`)),
  `response_payload` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`response_payload`)),
  `response_status` smallint(5) UNSIGNED DEFAULT NULL,
  `duration_ms` int(10) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `china_cost_calculator_logs`
--

CREATE TABLE `china_cost_calculator_logs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `action` varchar(30) NOT NULL DEFAULT 'calculate',
  `product_id` int(10) UNSIGNED DEFAULT NULL,
  `material_id` int(10) UNSIGNED DEFAULT NULL,
  `share_region` varchar(20) DEFAULT NULL,
  `share_phone` varchar(30) DEFAULT NULL,
  `qty` decimal(14,2) DEFAULT NULL,
  `unit_cost` decimal(14,4) DEFAULT NULL,
  `total_price` decimal(14,2) DEFAULT NULL,
  `share_message` text DEFAULT NULL,
  `meta` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`meta`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `chinese_layers`
--

CREATE TABLE `chinese_layers` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(200) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `chinese_id` varchar(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `chinese_layer_details`
--

CREATE TABLE `chinese_layer_details` (
  `id` int(10) UNSIGNED NOT NULL,
  `chinese_id` varchar(11) DEFAULT NULL,
  `chinese_name` varchar(200) DEFAULT NULL,
  `thickness` varchar(200) DEFAULT NULL,
  `layer_id` varchar(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `chinese_part_numbers`
--

CREATE TABLE `chinese_part_numbers` (
  `id` int(10) UNSIGNED NOT NULL,
  `chinese_name` varchar(255) DEFAULT NULL,
  `chinese_id` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `name` varchar(255) DEFAULT NULL,
  `finish_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `clear_image_base_prices`
--

CREATE TABLE `clear_image_base_prices` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(200) DEFAULT NULL,
  `setup_charges` varchar(200) DEFAULT NULL,
  `price_per_1k` varchar(200) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `clear_image_boards`
--

CREATE TABLE `clear_image_boards` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(200) DEFAULT NULL,
  `gram` varchar(200) DEFAULT NULL,
  `length` varchar(200) DEFAULT NULL,
  `width` varchar(200) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `price` varchar(200) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `clear_image_cost_calculators`
--

CREATE TABLE `clear_image_cost_calculators` (
  `id` int(10) UNSIGNED NOT NULL,
  `job_name` varchar(200) DEFAULT NULL,
  `job_date` date DEFAULT NULL,
  `board_id` int(11) DEFAULT NULL,
  `length` varchar(200) DEFAULT NULL,
  `width` varchar(200) DEFAULT NULL,
  `quantity` varchar(200) DEFAULT NULL,
  `box_per_sheet` varchar(200) DEFAULT NULL,
  `sheet_quantity` varchar(200) DEFAULT NULL,
  `machine_name` int(11) DEFAULT NULL,
  `colorname` varchar(200) DEFAULT NULL,
  `job_process` longtext DEFAULT NULL,
  `calculation_view1` longtext DEFAULT NULL,
  `calculation_view2` longtext DEFAULT NULL,
  `calculation_view3` longtext DEFAULT NULL,
  `die_tool` varchar(200) DEFAULT NULL,
  `embose_tool` varchar(200) DEFAULT NULL,
  `total_price` varchar(200) DEFAULT NULL,
  `unit_price` varchar(200) DEFAULT NULL,
  `setup_sheet` varchar(200) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `cliq_users`
--

CREATE TABLE `cliq_users` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `email_id` varchar(255) NOT NULL,
  `zuid` varchar(255) DEFAULT NULL,
  `zoid` varchar(255) DEFAULT NULL,
  `display_name` varchar(255) DEFAULT NULL,
  `name` varchar(255) DEFAULT NULL,
  `organization_id` varchar(255) DEFAULT NULL,
  `user_type` varchar(255) DEFAULT NULL,
  `cliq_user_id` varchar(255) DEFAULT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `last_synced_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `colorwing_pouch_labour_times`
--

CREATE TABLE `colorwing_pouch_labour_times` (
  `id` int(10) UNSIGNED NOT NULL,
  `product_id` int(11) DEFAULT NULL,
  `mylor_bag_type` varchar(255) DEFAULT NULL,
  `multiplyer` varchar(255) DEFAULT NULL,
  `time_consumes` varchar(255) DEFAULT NULL,
  `speed_reduction` varchar(255) DEFAULT NULL,
  `type` varchar(255) DEFAULT NULL,
  `other_data` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `color_wing_products_synchronizations`
--

CREATE TABLE `color_wing_products_synchronizations` (
  `id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `combinations`
--

CREATE TABLE `combinations` (
  `id` int(10) UNSIGNED NOT NULL,
  `customer_id` int(11) DEFAULT NULL,
  `order_id` longtext DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `date` date NOT NULL,
  `biotech_jobcard_id` varchar(255) DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 0,
  `comment` varchar(255) DEFAULT NULL,
  `job_card_type` varchar(255) DEFAULT NULL,
  `die` varchar(255) DEFAULT NULL,
  `colorwing_id` int(11) DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `jobcard_approve_comment` varchar(200) DEFAULT NULL,
  `production_flow_system_id` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `combination_details`
--

CREATE TABLE `combination_details` (
  `id` int(10) UNSIGNED NOT NULL,
  `combination_id` int(11) DEFAULT NULL,
  `machine_id` int(11) DEFAULT NULL,
  `sheet_size_cutoff` varchar(200) DEFAULT NULL,
  `sheet_size_width` varchar(200) DEFAULT NULL,
  `wastage` varchar(200) DEFAULT '0',
  `benchmark` varchar(200) DEFAULT NULL,
  `total_ups` varchar(200) DEFAULT NULL,
  `ups_file_link` longtext DEFAULT NULL,
  `no_of_plate` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `order_wise_ups` text DEFAULT NULL,
  `die_id` int(11) DEFAULT NULL,
  `consumed_sheets` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `combination_detail_items`
--

CREATE TABLE `combination_detail_items` (
  `id` int(10) UNSIGNED NOT NULL,
  `combination_detail_id` int(11) DEFAULT NULL,
  `product_id` int(11) NOT NULL,
  `ups` int(11) DEFAULT NULL,
  `qty` varchar(200) DEFAULT '0',
  `required_qty` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `order_qty` int(11) DEFAULT NULL,
  `sheet` int(11) DEFAULT NULL,
  `final_qty` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `combination_orders`
--

CREATE TABLE `combination_orders` (
  `id` int(11) NOT NULL,
  `combination_id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `combination_process_activities`
--

CREATE TABLE `combination_process_activities` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `combination_id` bigint(20) UNSIGNED NOT NULL,
  `combination_detail_id` bigint(20) UNSIGNED DEFAULT NULL,
  `process_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `old_status` tinyint(4) DEFAULT NULL,
  `new_status` tinyint(4) NOT NULL,
  `note` varchar(500) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `combination_process_logs`
--

CREATE TABLE `combination_process_logs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `combination_id` bigint(20) UNSIGNED NOT NULL,
  `combination_detail_id` bigint(20) UNSIGNED DEFAULT NULL,
  `process_id` bigint(20) UNSIGNED NOT NULL,
  `status` tinyint(4) NOT NULL DEFAULT 0,
  `consumed_sheets` int(11) DEFAULT NULL,
  `started_at` timestamp NULL DEFAULT NULL,
  `completed_at` timestamp NULL DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `updated_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `combination_sub_processes`
--

CREATE TABLE `combination_sub_processes` (
  `id` int(11) NOT NULL,
  `combination_id` int(11) DEFAULT NULL,
  `process_id` int(11) DEFAULT NULL,
  `combine_finish_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `comments`
--

CREATE TABLE `comments` (
  `id` int(10) UNSIGNED NOT NULL,
  `sender_id` int(11) DEFAULT NULL,
  `module_type` varchar(255) DEFAULT NULL,
  `module_id` int(11) DEFAULT NULL,
  `file_type` varchar(255) DEFAULT NULL,
  `message` longtext DEFAULT NULL,
  `url` varchar(255) DEFAULT NULL,
  `file_name` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `commercial_orders`
--

CREATE TABLE `commercial_orders` (
  `id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `sale_represent_id` int(11) DEFAULT NULL,
  `customer_id` int(11) DEFAULT NULL,
  `date` date DEFAULT NULL,
  `status` int(11) NOT NULL DEFAULT 0,
  `project_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `commercial_orders_ignor_ids`
--

CREATE TABLE `commercial_orders_ignor_ids` (
  `id` int(10) UNSIGNED NOT NULL,
  `combination` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `commercial_order_categories`
--

CREATE TABLE `commercial_order_categories` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(200) DEFAULT NULL,
  `data` longtext DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `img` varchar(255) DEFAULT NULL,
  `zoho_ref_id` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `commercial_order_details`
--

CREATE TABLE `commercial_order_details` (
  `id` int(10) UNSIGNED NOT NULL,
  `sub_category_id` int(11) DEFAULT NULL,
  `project_name` varchar(200) DEFAULT NULL,
  `no_of_sku` int(11) DEFAULT NULL,
  `sku_name` longtext DEFAULT NULL,
  `sku_qty` longtext DEFAULT NULL,
  `printing_option_check` longtext DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `commercial_order_id` int(11) DEFAULT NULL,
  `board_id` int(11) DEFAULT NULL,
  `shipping_id` int(11) DEFAULT NULL,
  `product_data` longtext DEFAULT NULL,
  `product_cost` longtext DEFAULT NULL,
  `shipment_options` longtext DEFAULT NULL,
  `shipment_cost` longtext DEFAULT NULL,
  `markup` longtext DEFAULT NULL,
  `order_no` varchar(12) NOT NULL,
  `ups_option` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `commercial_order_products`
--

CREATE TABLE `commercial_order_products` (
  `id` int(10) UNSIGNED NOT NULL,
  `sinalite_id` int(11) DEFAULT NULL,
  `category` varchar(200) DEFAULT NULL,
  `sina_cat` varchar(200) DEFAULT NULL,
  `name` varchar(200) DEFAULT NULL,
  `sku` varchar(200) DEFAULT NULL,
  `img` longtext DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `commercial_order_tokens`
--

CREATE TABLE `commercial_order_tokens` (
  `id` int(10) UNSIGNED NOT NULL,
  `token` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `commodities`
--

CREATE TABLE `commodities` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(200) DEFAULT NULL,
  `code` varchar(200) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `company_details`
--

CREATE TABLE `company_details` (
  `id` int(10) UNSIGNED NOT NULL,
  `address_line1` varchar(200) DEFAULT NULL,
  `address_line2` varchar(200) DEFAULT NULL,
  `phone` varchar(200) DEFAULT NULL,
  `direct` varchar(200) DEFAULT NULL,
  `website` varchar(200) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `complete_invoices`
--

CREATE TABLE `complete_invoices` (
  `id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `complete_orders`
--

CREATE TABLE `complete_orders` (
  `id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `contacts`
--

CREATE TABLE `contacts` (
  `id` int(10) UNSIGNED NOT NULL,
  `f_name` varchar(200) DEFAULT NULL,
  `l_name` varchar(200) DEFAULT NULL,
  `email` varchar(200) DEFAULT NULL,
  `phone` varchar(200) DEFAULT NULL,
  `mobile` varchar(200) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `customer_id` int(11) DEFAULT NULL,
  `zoho_id` varchar(200) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `contact_infos`
--

CREATE TABLE `contact_infos` (
  `id` int(10) UNSIGNED NOT NULL,
  `profile` varchar(200) DEFAULT NULL,
  `email` varchar(200) DEFAULT NULL,
  `phone` varchar(200) DEFAULT NULL,
  `address` varchar(200) DEFAULT NULL,
  `website` varchar(200) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `name` varchar(200) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `country`
--

CREATE TABLE `country` (
  `id` int(11) NOT NULL,
  `country` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `country_currencies`
--

CREATE TABLE `country_currencies` (
  `id` int(10) UNSIGNED NOT NULL,
  `country` varchar(255) DEFAULT NULL,
  `currency` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `currency_sign` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `country_sources`
--

CREATE TABLE `country_sources` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(200) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `image` longtext DEFAULT NULL,
  `production_flow_system_id` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `country_sources_xml_machine`
--

CREATE TABLE `country_sources_xml_machine` (
  `id` int(10) UNSIGNED NOT NULL,
  `country_source_id` int(11) DEFAULT NULL,
  `xml_machine_id` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `crm_representatives`
--

CREATE TABLE `crm_representatives` (
  `id` int(10) UNSIGNED NOT NULL,
  `representative_name` varchar(255) DEFAULT NULL,
  `type` varchar(100) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `currency`
--

CREATE TABLE `currency` (
  `id` int(11) NOT NULL,
  `currency` varchar(100) DEFAULT NULL,
  `code` varchar(100) DEFAULT NULL,
  `symbol` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `customers`
--

CREATE TABLE `customers` (
  `id` int(10) UNSIGNED NOT NULL,
  `eligible_for_conversion` tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `name` varchar(191) DEFAULT NULL,
  `company_name` varchar(500) DEFAULT NULL,
  `phone_no` varchar(191) DEFAULT NULL,
  `int_status` int(11) NOT NULL DEFAULT 0,
  `dupli_status` int(11) NOT NULL DEFAULT 0,
  `email` varchar(191) DEFAULT NULL,
  `exhibition_app_ref_no` varchar(255) DEFAULT NULL,
  `address` varchar(191) DEFAULT NULL,
  `city` varchar(191) DEFAULT NULL,
  `customer_type` varchar(500) DEFAULT NULL,
  `state` varchar(255) DEFAULT NULL,
  `zipcode` varchar(255) DEFAULT NULL,
  `website` varchar(255) DEFAULT NULL,
  `type` varchar(100) NOT NULL DEFAULT 'local',
  `country_id` int(11) DEFAULT NULL,
  `currency_id` int(11) DEFAULT 2,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `biotech_id` int(11) DEFAULT NULL,
  `street` varchar(200) DEFAULT NULL,
  `whatsapp` varchar(200) DEFAULT NULL,
  `mobile` varchar(200) DEFAULT NULL,
  `terms` int(11) DEFAULT 3,
  `credit_limit` decimal(12,2) DEFAULT NULL,
  `due_days` smallint(5) UNSIGNED DEFAULT NULL,
  `status_active` int(11) DEFAULT 1,
  `sale_representative` int(11) DEFAULT NULL,
  `lookup` varchar(300) DEFAULT NULL,
  `odoo_id` int(20) DEFAULT NULL,
  `dynamic_status` int(11) DEFAULT NULL,
  `last_name` varchar(200) DEFAULT NULL,
  `exhibition_detail_id` int(11) DEFAULT NULL,
  `zoho_ref_type` varchar(200) DEFAULT NULL,
  `zoho_ref_id` varchar(255) DEFAULT NULL,
  `lead_source` varchar(200) DEFAULT NULL,
  `tags` text DEFAULT NULL,
  `erp_update` int(11) NOT NULL DEFAULT 0,
  `zoho_lead_source` varchar(200) DEFAULT NULL,
  `zoho_tags` longtext DEFAULT NULL,
  `referral_id` int(11) DEFAULT NULL,
  `referral_commission` int(11) DEFAULT NULL,
  `credit_charge` tinyint(1) NOT NULL DEFAULT 0,
  `last_activity_time` timestamp NULL DEFAULT NULL,
  `company_id` int(11) NOT NULL DEFAULT 1,
  `cloned_from_customer_id` bigint(20) UNSIGNED DEFAULT NULL,
  `production_flow_system_id` varchar(50) DEFAULT NULL,
  `odoo_company_name` varchar(255) DEFAULT NULL,
  `first_payment_date` date DEFAULT NULL,
  `first_payment` int(11) DEFAULT NULL,
  `sync_with_zoho` tinyint(1) NOT NULL DEFAULT 0,
  `crm_match_lead_ids` text DEFAULT NULL,
  `crm_match_tags` text DEFAULT NULL,
  `crm_match_count` int(10) UNSIGNED DEFAULT NULL,
  `crm_assigned_exhibition_id` int(10) UNSIGNED DEFAULT NULL,
  `policy_proof` longtext DEFAULT NULL,
  `bd_id` int(11) DEFAULT NULL,
  `bd_edit` tinyint(1) NOT NULL DEFAULT 0,
  `bd_edit_until` timestamp NULL DEFAULT NULL,
  `bd_edit_granted_at` timestamp NULL DEFAULT NULL,
  `bd_edit_granted_by` bigint(20) UNSIGNED DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `e-comm` int(11) NOT NULL DEFAULT 0,
  `is_dispute` tinyint(1) NOT NULL DEFAULT 0,
  `matched_ids` text DEFAULT NULL,
  `matched_reasons` text DEFAULT NULL,
  `dispute_resolve` tinyint(1) NOT NULL DEFAULT 0,
  `customer_lead_source` varchar(200) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `customer_360_ai_analysis`
--

CREATE TABLE `customer_360_ai_analysis` (
  `id` int(10) UNSIGNED NOT NULL,
  `response` longtext DEFAULT NULL,
  `query_id` int(11) DEFAULT NULL,
  `customer_id` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `ai_analysis` longtext DEFAULT NULL,
  `conversation` longtext DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `customer_aging_reports`
--

CREATE TABLE `customer_aging_reports` (
  `id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `customer_bd_edit_grants`
--

CREATE TABLE `customer_bd_edit_grants` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `customer_id` bigint(20) UNSIGNED NOT NULL,
  `sale_representative_id` bigint(20) UNSIGNED DEFAULT NULL,
  `batch_key` varchar(40) DEFAULT NULL,
  `bd_id` bigint(20) UNSIGNED DEFAULT NULL,
  `granted_by` bigint(20) UNSIGNED DEFAULT NULL,
  `granted_at` timestamp NOT NULL,
  `expires_at` timestamp NOT NULL,
  `revoked_at` timestamp NULL DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `note` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `customer_conversion_round_robin`
--

CREATE TABLE `customer_conversion_round_robin` (
  `id` int(10) UNSIGNED NOT NULL,
  `last_assigned_user_id` int(10) UNSIGNED DEFAULT NULL,
  `last_customer_id` int(10) UNSIGNED DEFAULT NULL,
  `assignment_count` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `customer_ledgers`
--

CREATE TABLE `customer_ledgers` (
  `id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `customer_orders`
--

CREATE TABLE `customer_orders` (
  `id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `customer_owner_transfers`
--

CREATE TABLE `customer_owner_transfers` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `customer_id` bigint(20) UNSIGNED NOT NULL,
  `from_owner_id` bigint(20) UNSIGNED DEFAULT NULL,
  `to_owner_id` bigint(20) UNSIGNED NOT NULL,
  `comment` text NOT NULL,
  `transferred_by` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `customer_payment_methods`
--

CREATE TABLE `customer_payment_methods` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(200) DEFAULT NULL,
  `odoo_id` int(11) DEFAULT NULL,
  `company_id` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `customer_products`
--

CREATE TABLE `customer_products` (
  `id` int(10) UNSIGNED NOT NULL,
  `customer_id` int(11) DEFAULT NULL,
  `product` varchar(200) DEFAULT NULL,
  `image` longtext DEFAULT NULL,
  `c1` varchar(200) DEFAULT NULL,
  `c2` varchar(200) DEFAULT NULL,
  `c3` varchar(200) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `name` varchar(200) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `customer_reports`
--

CREATE TABLE `customer_reports` (
  `id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `customer_report_cache`
--

CREATE TABLE `customer_report_cache` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `customer_id` int(11) NOT NULL,
  `report_date` date DEFAULT NULL,
  `revenue` decimal(15,2) DEFAULT 0.00,
  `sales` decimal(15,2) DEFAULT 0.00 COMMENT 'Invoices total with payment',
  `total_orders` int(11) DEFAULT 0,
  `total_quoted_products` int(11) DEFAULT 0,
  `has_payment` tinyint(1) DEFAULT 0,
  `has_quote` tinyint(1) DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `customer_ship_tos`
--

CREATE TABLE `customer_ship_tos` (
  `id` int(10) UNSIGNED NOT NULL,
  `customer_id` int(11) NOT NULL,
  `name` varchar(255) DEFAULT NULL,
  `company_name` varchar(255) DEFAULT NULL,
  `phone_no` varchar(150) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `city` varchar(255) DEFAULT NULL,
  `state` varchar(200) DEFAULT NULL,
  `zipcode` varchar(20) DEFAULT NULL,
  `website` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `street` varchar(200) DEFAULT NULL,
  `mobile` varchar(200) DEFAULT NULL,
  `whatsapp` varchar(200) DEFAULT NULL,
  `status_active` int(11) DEFAULT 1,
  `lookup` varchar(300) DEFAULT NULL,
  `country` varchar(200) DEFAULT NULL,
  `country_id` int(10) UNSIGNED DEFAULT NULL,
  `state_id` int(10) UNSIGNED DEFAULT NULL,
  `city_id` int(10) UNSIGNED DEFAULT NULL,
  `ship_to_version` tinyint(3) UNSIGNED NOT NULL DEFAULT 1,
  `production_flow_system_id` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `custom_company_details`
--

CREATE TABLE `custom_company_details` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(200) DEFAULT NULL,
  `company_name` varchar(200) DEFAULT NULL,
  `phone_no` varchar(200) DEFAULT NULL,
  `email` varchar(200) DEFAULT NULL,
  `address` varchar(200) DEFAULT NULL,
  `city` varchar(200) DEFAULT NULL,
  `state` varchar(200) DEFAULT NULL,
  `country` varchar(200) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `street` varchar(200) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `custom_invoices`
--

CREATE TABLE `custom_invoices` (
  `id` int(10) UNSIGNED NOT NULL,
  `from` int(11) DEFAULT NULL,
  `to` int(11) DEFAULT NULL,
  `tracking_number` varchar(200) DEFAULT NULL,
  `inv_id` int(11) DEFAULT NULL,
  `date` date DEFAULT NULL,
  `shipment_id` varchar(200) DEFAULT NULL,
  `total_pakages` varchar(202) DEFAULT NULL,
  `total_weight` varchar(200) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `order_id` varchar(200) DEFAULT NULL,
  `close` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `custom_invoice_details`
--

CREATE TABLE `custom_invoice_details` (
  `id` int(10) UNSIGNED NOT NULL,
  `units` varchar(200) DEFAULT NULL,
  `commodity_id` int(11) DEFAULT NULL,
  `amount` varchar(200) DEFAULT NULL,
  `line_total` varchar(200) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `p_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `custom_mylor_bag_price_logs`
--

CREATE TABLE `custom_mylor_bag_price_logs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `imageid` int(11) DEFAULT NULL,
  `board_id` int(11) DEFAULT NULL,
  `no_of_sku` int(11) DEFAULT NULL,
  `qtys` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`qtys`)),
  `micro` decimal(10,2) DEFAULT NULL,
  `mil` decimal(10,2) DEFAULT NULL,
  `ship` int(11) DEFAULT NULL,
  `dimensionall` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`dimensionall`)),
  `all_finishing` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`all_finishing`)),
  `tiers` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`tiers`)),
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(500) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `custom_quotes`
--

CREATE TABLE `custom_quotes` (
  `id` int(10) UNSIGNED NOT NULL,
  `ref_order_id` int(11) DEFAULT NULL,
  `job_date` date DEFAULT NULL,
  `customer_id` int(11) DEFAULT NULL,
  `sale_representative_id` int(11) DEFAULT NULL,
  `special_requirement` text DEFAULT NULL,
  `quotation_status` int(11) DEFAULT 0,
  `color` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `dylasis_status` int(11) NOT NULL DEFAULT 0,
  `status_order` int(11) NOT NULL DEFAULT 0,
  `estimate_status` int(11) DEFAULT 0,
  `split` int(11) DEFAULT 1,
  `shipment_id` int(11) DEFAULT NULL,
  `query_project_name` varchar(255) DEFAULT NULL,
  `plan` longtext DEFAULT NULL,
  `processing` tinyint(1) NOT NULL DEFAULT 0,
  `project_id` int(11) DEFAULT NULL,
  `p_id` int(11) DEFAULT NULL,
  `status_for_die` int(1) NOT NULL DEFAULT 1,
  `quote_by` int(11) DEFAULT NULL,
  `tag` int(11) DEFAULT NULL,
  `comment` varchar(200) DEFAULT NULL,
  `tag_img` longtext DEFAULT NULL,
  `dimensions_on_weight_calculate` varchar(255) DEFAULT NULL,
  `weight_calculate` tinyint(1) NOT NULL DEFAULT 1,
  `quote_date` timestamp NULL DEFAULT NULL,
  `version` int(11) NOT NULL DEFAULT 0,
  `manager_comments` text DEFAULT NULL,
  `designer_id` int(11) DEFAULT 0,
  `last_designer_id` int(11) NOT NULL DEFAULT 0,
  `tags` int(11) DEFAULT NULL,
  `ref_invoice` varchar(200) DEFAULT NULL,
  `zoho_ref_id` varchar(50) DEFAULT NULL,
  `quote_ref_id` int(11) DEFAULT NULL,
  `zoho_sync` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `custom_quote_details`
--

CREATE TABLE `custom_quote_details` (
  `id` int(10) UNSIGNED NOT NULL,
  `us_customer_order_id` int(11) DEFAULT NULL,
  `job_name` varchar(255) DEFAULT NULL,
  `job_type` varchar(255) DEFAULT NULL,
  `board_id` int(11) DEFAULT NULL,
  `bench_mark` varchar(255) DEFAULT NULL,
  `benchMark_sample` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `special_requirement` text DEFAULT NULL,
  `dimension` varchar(500) DEFAULT NULL,
  `image` varchar(200) DEFAULT NULL,
  `first` varchar(200) DEFAULT NULL,
  `glass` varchar(200) DEFAULT NULL,
  `bossing` varchar(100) DEFAULT NULL,
  `cut` varchar(100) DEFAULT NULL,
  `pasting` varchar(200) DEFAULT NULL,
  `color` varchar(100) DEFAULT NULL,
  `unit` varchar(50) DEFAULT NULL,
  `sku_name` longtext DEFAULT NULL,
  `sku_qty` longtext DEFAULT NULL,
  `sku_qty1` longtext DEFAULT NULL,
  `sku_qty2` longtext DEFAULT NULL,
  `sku_qty3` longtext DEFAULT NULL,
  `checkbox` int(11) DEFAULT 0,
  `no_of_qty` int(11) DEFAULT NULL,
  `sky_child` varchar(200) DEFAULT NULL,
  `area` varchar(100) DEFAULT NULL,
  `file` longtext DEFAULT NULL,
  `price1` varchar(200) DEFAULT NULL,
  `price2` varchar(200) DEFAULT NULL,
  `price3` varchar(200) DEFAULT NULL,
  `order_urgency` varchar(200) DEFAULT NULL,
  `child_resistant` varchar(200) DEFAULT NULL,
  `tear_notch` varchar(200) DEFAULT NULL,
  `zipper` varchar(200) DEFAULT NULL,
  `hanghole` varchar(200) DEFAULT NULL,
  `hole` varchar(50) DEFAULT NULL,
  `layer` varchar(200) DEFAULT NULL,
  `thickness` varchar(200) DEFAULT NULL,
  `layer_no` int(11) DEFAULT NULL,
  `type` int(11) DEFAULT NULL,
  `unit_cost1` varchar(200) DEFAULT NULL,
  `actual_cost1` varchar(200) DEFAULT NULL,
  `actual_cost2` varchar(200) DEFAULT NULL,
  `actual_cost3` varchar(200) DEFAULT NULL,
  `unit_cost2` varchar(200) DEFAULT NULL,
  `unit_cost3` varchar(200) DEFAULT NULL,
  `main_type` varchar(555) DEFAULT NULL,
  `extra_finishes` varchar(500) DEFAULT NULL,
  `barrier_material` varchar(500) DEFAULT NULL,
  `thickness_micro` varchar(500) DEFAULT NULL,
  `thickness_mil` varchar(500) DEFAULT NULL,
  `sample_img` longtext DEFAULT NULL,
  `direction` varchar(500) DEFAULT NULL,
  `core_dia` varchar(200) DEFAULT NULL,
  `lenght` varchar(200) DEFAULT NULL,
  `width` varchar(200) DEFAULT NULL,
  `height` varchar(200) DEFAULT NULL,
  `shipping` varchar(200) DEFAULT NULL,
  `time` varchar(200) DEFAULT NULL,
  `ups_service` varchar(200) DEFAULT NULL,
  `printing_option_check` longtext DEFAULT NULL,
  `shipping_charges` varchar(200) DEFAULT '0.',
  `process` int(11) DEFAULT 0,
  `no_of_label_per_roll` varchar(200) DEFAULT NULL,
  `label_type` int(11) DEFAULT NULL,
  `order_no` int(200) NOT NULL,
  `edit_type` int(11) NOT NULL DEFAULT 1,
  `product_cost` varchar(200) DEFAULT NULL,
  `shipment_cost_unit` varchar(200) DEFAULT NULL,
  `final_cost` varchar(200) DEFAULT NULL,
  `wps` varchar(200) DEFAULT NULL,
  `single_unit_weight` varchar(200) DEFAULT NULL,
  `log_detail` longtext DEFAULT NULL,
  `country_source_id` varchar(200) DEFAULT NULL,
  `sheet_ups` int(11) DEFAULT 6,
  `extra_prices` text DEFAULT NULL,
  `pr_total` text DEFAULT NULL,
  `xml_request` tinyint(4) NOT NULL DEFAULT 0,
  `dxf_file_path` longtext DEFAULT NULL,
  `dxf_file_path_2` longtext DEFAULT NULL,
  `dfx_firebase_file` longtext DEFAULT NULL,
  `query_project_name` varchar(255) DEFAULT NULL,
  `shipment_cost_per_kg` text DEFAULT NULL,
  `total_shipment_cost` text DEFAULT NULL,
  `product_cost_per_kg` text DEFAULT NULL,
  `total_product_cost` text DEFAULT NULL,
  `total_unit_price` text DEFAULT NULL,
  `premium_percentage` text DEFAULT NULL,
  `premium_amount` text DEFAULT NULL,
  `machineused` text DEFAULT NULL,
  `groupcheck` varchar(200) NOT NULL DEFAULT '',
  `old_suggested` varchar(255) DEFAULT NULL,
  `old_final_cost` varchar(255) DEFAULT NULL,
  `old_total` varchar(255) DEFAULT NULL,
  `plans` varchar(255) DEFAULT NULL,
  `die_length` decimal(20,0) DEFAULT NULL,
  `die_width` decimal(20,0) DEFAULT NULL,
  `dfx_firebase_file_2` longtext DEFAULT NULL,
  `processing` text DEFAULT NULL,
  `rec_die` longtext DEFAULT NULL,
  `sample_create` varchar(200) DEFAULT NULL,
  `cad_no` varchar(200) DEFAULT NULL,
  `pdf_id` int(11) DEFAULT NULL,
  `old_suggested_price` longtext DEFAULT NULL,
  `old_detail_id` int(11) DEFAULT NULL,
  `estimate_tier` int(11) DEFAULT NULL,
  `previous_finishes` text DEFAULT NULL,
  `previous_length_width_height` varchar(255) DEFAULT NULL,
  `weight_calculate_other` varchar(255) DEFAULT NULL,
  `dxf_file_path_3` longtext DEFAULT NULL,
  `dfx_firebase_file_3` longtext DEFAULT NULL,
  `dxf_file_path_4` longtext DEFAULT NULL,
  `dfx_firebase_file_4` longtext DEFAULT NULL,
  `startup_charges` varchar(100) NOT NULL DEFAULT '0',
  `referral_unitprice` text DEFAULT NULL,
  `referral_totalprice` text DEFAULT NULL,
  `maximum_roll_dia` varchar(20) DEFAULT NULL,
  `old_micron` int(11) DEFAULT NULL,
  `old_area` float DEFAULT NULL,
  `production_country` int(11) DEFAULT NULL,
  `final_unit_price1` varchar(20) DEFAULT NULL,
  `final_unit_price2` varchar(20) DEFAULT NULL,
  `final_unit_price3` varchar(20) DEFAULT NULL,
  `final_price1` varchar(20) DEFAULT NULL,
  `final_price2` varchar(20) DEFAULT NULL,
  `final_price3` varchar(20) DEFAULT NULL,
  `referral_percentage` varchar(20) DEFAULT NULL,
  `print_machine` varchar(100) DEFAULT NULL,
  `area_required` tinyint(1) NOT NULL DEFAULT 0,
  `area_auto` tinyint(1) NOT NULL DEFAULT 0,
  `dim_after_process` varchar(50) DEFAULT NULL,
  `process_auto` tinyint(1) NOT NULL DEFAULT 0,
  `zoho_ref_id` varchar(50) DEFAULT NULL,
  `design_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `custom_quote_detail_finishings`
--

CREATE TABLE `custom_quote_detail_finishings` (
  `id` int(10) UNSIGNED NOT NULL,
  `query_detail_id` int(11) DEFAULT NULL,
  `finishing_id` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `value` varchar(255) DEFAULT NULL,
  `status` int(11) NOT NULL DEFAULT 1,
  `forcefully` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `dashboard_data`
--

CREATE TABLE `dashboard_data` (
  `id` int(11) NOT NULL,
  `data` text NOT NULL,
  `report_type` varchar(20) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `user_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `dashboard_tokens`
--

CREATE TABLE `dashboard_tokens` (
  `id` int(10) UNSIGNED NOT NULL,
  `token` varchar(200) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `used` int(11) DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `database_backups`
--

CREATE TABLE `database_backups` (
  `id` int(10) UNSIGNED NOT NULL,
  `db_name` varchar(200) DEFAULT NULL,
  `folder_path` varchar(200) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `status` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `data_rows`
--

CREATE TABLE `data_rows` (
  `id` int(10) UNSIGNED NOT NULL,
  `data_type_id` int(10) UNSIGNED NOT NULL,
  `field` varchar(255) NOT NULL,
  `type` varchar(255) NOT NULL,
  `display_name` varchar(255) NOT NULL,
  `required` tinyint(1) NOT NULL DEFAULT 0,
  `browse` tinyint(1) NOT NULL DEFAULT 1,
  `read` tinyint(1) NOT NULL DEFAULT 1,
  `edit` tinyint(1) NOT NULL DEFAULT 1,
  `add` tinyint(1) NOT NULL DEFAULT 1,
  `delete` tinyint(1) NOT NULL DEFAULT 1,
  `details` text DEFAULT NULL,
  `order` int(11) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `data_types`
--

CREATE TABLE `data_types` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `display_name_singular` varchar(255) NOT NULL,
  `display_name_plural` varchar(255) NOT NULL,
  `icon` varchar(255) DEFAULT NULL,
  `model_name` varchar(255) DEFAULT NULL,
  `policy_name` varchar(255) DEFAULT NULL,
  `controller` varchar(255) DEFAULT NULL,
  `description` varchar(255) DEFAULT NULL,
  `generate_permissions` tinyint(1) NOT NULL DEFAULT 0,
  `server_side` tinyint(4) NOT NULL DEFAULT 0,
  `details` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `db_backup_logs`
--

CREATE TABLE `db_backup_logs` (
  `id` int(10) UNSIGNED NOT NULL,
  `db_name` varchar(200) DEFAULT NULL,
  `folder_id` varchar(200) DEFAULT NULL,
  `file_id` varchar(200) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `delivered_orders`
--

CREATE TABLE `delivered_orders` (
  `id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `designer_commission_targets`
--

CREATE TABLE `designer_commission_targets` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `display_name` varchar(255) DEFAULT NULL,
  `monthly_target` int(10) UNSIGNED NOT NULL DEFAULT 40,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `designer_pdf_logs`
--

CREATE TABLE `designer_pdf_logs` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `pdf_id` int(11) DEFAULT NULL,
  `status` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `designer_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `designer_reports`
--

CREATE TABLE `designer_reports` (
  `id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `design_Artificials`
--

CREATE TABLE `design_Artificials` (
  `id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `dhl_fuel_subcharges`
--

CREATE TABLE `dhl_fuel_subcharges` (
  `id` int(10) UNSIGNED NOT NULL,
  `from` date DEFAULT NULL,
  `to` date DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `rate` varchar(200) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `dictionaries`
--

CREATE TABLE `dictionaries` (
  `id` int(10) UNSIGNED NOT NULL,
  `data` longtext DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `name` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `die_boards`
--

CREATE TABLE `die_boards` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(255) DEFAULT NULL,
  `image` text DEFAULT NULL,
  `sheet_length` int(11) DEFAULT NULL,
  `sheet_width` int(11) DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `production_flow_system_id` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `facility_id` int(11) DEFAULT NULL,
  `country_id` int(11) DEFAULT NULL,
  `die_choice` enum('new','old') NOT NULL DEFAULT 'new'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `die_products`
--

CREATE TABLE `die_products` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `die_board_id` int(10) UNSIGNED NOT NULL,
  `product_id` int(10) UNSIGNED NOT NULL,
  `dimensions` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`dimensions`)),
  `ups` int(10) UNSIGNED NOT NULL,
  `production_flow_system_id` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `dispute_customers`
--

CREATE TABLE `dispute_customers` (
  `id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `dlux_data_2025_01`
--

CREATE TABLE `dlux_data_2025_01` (
  `id` int(10) UNSIGNED NOT NULL,
  `col_1` text DEFAULT NULL,
  `date` text DEFAULT NULL,
  `col_3` text DEFAULT NULL,
  `col_4` text DEFAULT NULL,
  `po` text DEFAULT NULL,
  `col_6` text DEFAULT NULL,
  `col_7` text DEFAULT NULL,
  `col_8` text DEFAULT NULL,
  `qty` text DEFAULT NULL,
  `unit_price` text DEFAULT NULL,
  `total` text DEFAULT NULL,
  `col_12` text DEFAULT NULL,
  `col_13` text DEFAULT NULL,
  `col_14` text DEFAULT NULL,
  `col_15` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `dlux_data_2025_02`
--

CREATE TABLE `dlux_data_2025_02` (
  `id` int(10) UNSIGNED NOT NULL,
  `no` text DEFAULT NULL,
  `date` text DEFAULT NULL,
  `po` text DEFAULT NULL,
  `qty` text DEFAULT NULL,
  `unit_price` text DEFAULT NULL,
  `total` text DEFAULT NULL,
  `col_7` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `dlux_data_2025_03`
--

CREATE TABLE `dlux_data_2025_03` (
  `id` int(10) UNSIGNED NOT NULL,
  `col_1` text DEFAULT NULL,
  `date` text DEFAULT NULL,
  `col_3` text DEFAULT NULL,
  `col_4` text DEFAULT NULL,
  `po` text DEFAULT NULL,
  `col_6` text DEFAULT NULL,
  `col_7` text DEFAULT NULL,
  `col_8` text DEFAULT NULL,
  `qty` text DEFAULT NULL,
  `unit_price` text DEFAULT NULL,
  `total` text DEFAULT NULL,
  `col_12` text DEFAULT NULL,
  `col_13` text DEFAULT NULL,
  `col_14` text DEFAULT NULL,
  `col_15` text DEFAULT NULL,
  `col_16` text DEFAULT NULL,
  `col_17` text DEFAULT NULL,
  `col_18` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `dlux_data_2025_04`
--

CREATE TABLE `dlux_data_2025_04` (
  `id` int(10) UNSIGNED NOT NULL,
  `number` text DEFAULT NULL,
  `date` text DEFAULT NULL,
  `po` text DEFAULT NULL,
  `qty` text DEFAULT NULL,
  `unit_price` text DEFAULT NULL,
  `total` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `dlux_data_2025_05`
--

CREATE TABLE `dlux_data_2025_05` (
  `id` int(10) UNSIGNED NOT NULL,
  `col_1` text DEFAULT NULL,
  `date` text DEFAULT NULL,
  `po` text DEFAULT NULL,
  `qty` text DEFAULT NULL,
  `unit_price` text DEFAULT NULL,
  `total` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `dlux_data_2025_06`
--

CREATE TABLE `dlux_data_2025_06` (
  `id` int(10) UNSIGNED NOT NULL,
  `col_1` text DEFAULT NULL,
  `date` text DEFAULT NULL,
  `col_3` text DEFAULT NULL,
  `col_4` text DEFAULT NULL,
  `po` text DEFAULT NULL,
  `col_6` text DEFAULT NULL,
  `col_7` text DEFAULT NULL,
  `col_8` text DEFAULT NULL,
  `qty` text DEFAULT NULL,
  `unit_price` text DEFAULT NULL,
  `total` text DEFAULT NULL,
  `col_12` text DEFAULT NULL,
  `col_13` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `dlux_data_2025_07`
--

CREATE TABLE `dlux_data_2025_07` (
  `id` int(10) UNSIGNED NOT NULL,
  `col_1` text DEFAULT NULL,
  `date` text DEFAULT NULL,
  `col_3` text DEFAULT NULL,
  `col_4` text DEFAULT NULL,
  `po` text DEFAULT NULL,
  `col_6` text DEFAULT NULL,
  `col_7` text DEFAULT NULL,
  `col_8` text DEFAULT NULL,
  `qty` text DEFAULT NULL,
  `unit_price` text DEFAULT NULL,
  `total` text DEFAULT NULL,
  `col_12` text DEFAULT NULL,
  `col_13` text DEFAULT NULL,
  `col_14` text DEFAULT NULL,
  `col_15` text DEFAULT NULL,
  `col_16` text DEFAULT NULL,
  `col_17` text DEFAULT NULL,
  `col_18` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `dlux_data_2025_08`
--

CREATE TABLE `dlux_data_2025_08` (
  `id` int(10) UNSIGNED NOT NULL,
  `col_1` text DEFAULT NULL,
  `date` text DEFAULT NULL,
  `col_3` text DEFAULT NULL,
  `col_4` text DEFAULT NULL,
  `po` text DEFAULT NULL,
  `col_6` text DEFAULT NULL,
  `col_7` text DEFAULT NULL,
  `col_8` text DEFAULT NULL,
  `qty` text DEFAULT NULL,
  `unit_price` text DEFAULT NULL,
  `total` text DEFAULT NULL,
  `col_12` text DEFAULT NULL,
  `col_13` text DEFAULT NULL,
  `col_14` text DEFAULT NULL,
  `col_15` text DEFAULT NULL,
  `col_16` text DEFAULT NULL,
  `col_17` text DEFAULT NULL,
  `col_18` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `dlux_data_2025_09`
--

CREATE TABLE `dlux_data_2025_09` (
  `id` int(10) UNSIGNED NOT NULL,
  `po` text DEFAULT NULL,
  `qty` text DEFAULT NULL,
  `unit_price` text DEFAULT NULL,
  `total` text DEFAULT NULL,
  `date` text NOT NULL DEFAULT '2025/9/2'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `dlux_data_2025_10`
--

CREATE TABLE `dlux_data_2025_10` (
  `id` int(10) UNSIGNED NOT NULL,
  `col_1` text DEFAULT NULL,
  `date` text DEFAULT NULL,
  `col_3` text DEFAULT NULL,
  `col_4` text DEFAULT NULL,
  `po` text DEFAULT NULL,
  `col_6` text DEFAULT NULL,
  `col_7` text DEFAULT NULL,
  `col_8` text DEFAULT NULL,
  `qty` text DEFAULT NULL,
  `unit_price` text DEFAULT NULL,
  `total` text DEFAULT NULL,
  `col_12` text DEFAULT NULL,
  `col_13` text DEFAULT NULL,
  `col_14` text DEFAULT NULL,
  `col_15` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `dlux_data_2025_11`
--

CREATE TABLE `dlux_data_2025_11` (
  `id` int(10) UNSIGNED NOT NULL,
  `col_1` text DEFAULT NULL,
  `date` text DEFAULT NULL,
  `col_3` text DEFAULT NULL,
  `col_4` text DEFAULT NULL,
  `po` text DEFAULT NULL,
  `col_6` text DEFAULT NULL,
  `col_7` text DEFAULT NULL,
  `col_8` text DEFAULT NULL,
  `qty` text DEFAULT NULL,
  `unit_price` text DEFAULT NULL,
  `total` text DEFAULT NULL,
  `col_12` text DEFAULT NULL,
  `col_13` text DEFAULT NULL,
  `col_14` text DEFAULT NULL,
  `col_15` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `dlux_data_2025_12`
--

CREATE TABLE `dlux_data_2025_12` (
  `id` int(10) UNSIGNED NOT NULL,
  `col_1` text DEFAULT NULL,
  `date` text DEFAULT NULL,
  `col_3` text DEFAULT NULL,
  `col_4` text DEFAULT NULL,
  `po` text DEFAULT NULL,
  `col_6` text DEFAULT NULL,
  `col_7` text DEFAULT NULL,
  `col_8` text DEFAULT NULL,
  `qty` text DEFAULT NULL,
  `unit_price` text DEFAULT NULL,
  `total` text DEFAULT NULL,
  `col_12` text DEFAULT NULL,
  `col_13` text DEFAULT NULL,
  `col_14` text DEFAULT NULL,
  `col_15` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `dlux_data_2026_01`
--

CREATE TABLE `dlux_data_2026_01` (
  `id` int(10) UNSIGNED NOT NULL,
  `col_1` text DEFAULT NULL,
  `date` text DEFAULT NULL,
  `col_3` text DEFAULT NULL,
  `col_4` text DEFAULT NULL,
  `po` text DEFAULT NULL,
  `col_6` text DEFAULT NULL,
  `col_7` text DEFAULT NULL,
  `col_8` text DEFAULT NULL,
  `qty` text DEFAULT NULL,
  `unit_price` text DEFAULT NULL,
  `total` text DEFAULT NULL,
  `col_12` text DEFAULT NULL,
  `col_13` text DEFAULT NULL,
  `col_14` text DEFAULT NULL,
  `col_15` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `dlux_data_2026_02`
--

CREATE TABLE `dlux_data_2026_02` (
  `id` int(10) UNSIGNED NOT NULL,
  `col_1` text DEFAULT NULL,
  `date` text DEFAULT NULL,
  `col_3` text DEFAULT NULL,
  `col_4` text DEFAULT NULL,
  `po` text DEFAULT NULL,
  `col_6` text DEFAULT NULL,
  `col_7` text DEFAULT NULL,
  `col_8` text DEFAULT NULL,
  `qty` text DEFAULT NULL,
  `unit_price` text DEFAULT NULL,
  `total` text DEFAULT NULL,
  `col_12` text DEFAULT NULL,
  `col_13` text DEFAULT NULL,
  `col_14` text DEFAULT NULL,
  `col_15` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `dlux_data_2026_03`
--

CREATE TABLE `dlux_data_2026_03` (
  `id` int(10) UNSIGNED NOT NULL,
  `col_1` text DEFAULT NULL,
  `date` text DEFAULT NULL,
  `col_3` text DEFAULT NULL,
  `col_4` text DEFAULT NULL,
  `po` text DEFAULT NULL,
  `col_6` text DEFAULT NULL,
  `col_7` text DEFAULT NULL,
  `col_8` text DEFAULT NULL,
  `qty` text DEFAULT NULL,
  `unit_price` text DEFAULT NULL,
  `total` text DEFAULT NULL,
  `col_12` text DEFAULT NULL,
  `col_13` text DEFAULT NULL,
  `col_14` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `dlux_data_2026_04`
--

CREATE TABLE `dlux_data_2026_04` (
  `id` int(10) UNSIGNED NOT NULL,
  `col_1` text DEFAULT NULL,
  `date` text DEFAULT NULL,
  `col_3` text DEFAULT NULL,
  `col_4` text DEFAULT NULL,
  `po` text DEFAULT NULL,
  `col_6` text DEFAULT NULL,
  `col_7` text DEFAULT NULL,
  `col_8` text DEFAULT NULL,
  `qty` text DEFAULT NULL,
  `unit_price` text DEFAULT NULL,
  `total` text DEFAULT NULL,
  `col_12` text DEFAULT NULL,
  `col_13` text DEFAULT NULL,
  `col_14` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `dlux_data_2026_05`
--

CREATE TABLE `dlux_data_2026_05` (
  `id` int(10) UNSIGNED NOT NULL,
  `col_1` text DEFAULT NULL,
  `po` text DEFAULT NULL,
  `qty` text DEFAULT NULL,
  `unit_price` text DEFAULT NULL,
  `per_unit_usd` text DEFAULT NULL,
  `total` text DEFAULT NULL,
  `date` text NOT NULL DEFAULT '2026/5/2',
  `total_usd` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `dlux_data_2026_06`
--

CREATE TABLE `dlux_data_2026_06` (
  `id` int(10) UNSIGNED NOT NULL,
  `po` text DEFAULT NULL,
  `qty` text DEFAULT NULL,
  `unit_price` text DEFAULT NULL,
  `total` text DEFAULT NULL,
  `usd_unit_price` text DEFAULT NULL,
  `usd_total_price` text DEFAULT NULL,
  `ai_unit_price` text DEFAULT NULL,
  `ai_total_price` text DEFAULT NULL,
  `erp_unit_price` text DEFAULT NULL,
  `erp_total_price` text DEFAULT NULL,
  `verified` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `dlux_data_2026_07`
--

CREATE TABLE `dlux_data_2026_07` (
  `id` int(10) UNSIGNED NOT NULL,
  `comments` text DEFAULT NULL,
  `po` text DEFAULT NULL,
  `comments2` text DEFAULT NULL,
  `qty` text DEFAULT NULL,
  `unit_price` text DEFAULT NULL,
  `total` text DEFAULT NULL,
  `usd_unit_price` varchar(255) DEFAULT NULL,
  `usd_total_price` varchar(255) DEFAULT NULL,
  `ai_unit_price` text DEFAULT NULL,
  `ai_total_price` text DEFAULT NULL,
  `erp_unit_price` text DEFAULT NULL,
  `erp_total_price` text DEFAULT NULL,
  `verified` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `dlux_final_orders`
--

CREATE TABLE `dlux_final_orders` (
  `id` int(10) UNSIGNED NOT NULL,
  `po` bigint(20) DEFAULT NULL,
  `gravure` tinyint(1) DEFAULT 0,
  `order_qty` int(11) DEFAULT NULL,
  `production_qty` int(11) DEFAULT NULL,
  `unit_price_before` varchar(255) DEFAULT NULL,
  `total_before` varchar(255) DEFAULT NULL,
  `additional` int(11) DEFAULT NULL,
  `total` varchar(255) DEFAULT NULL,
  `unit_price` text DEFAULT NULL,
  `comments` varchar(255) DEFAULT NULL,
  `usd_total` decimal(16,4) DEFAULT NULL,
  `usd_unit_price` varchar(255) DEFAULT NULL,
  `year` varchar(20) DEFAULT NULL,
  `month` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `dqr_dynamic_qr_codes`
--

CREATE TABLE `dqr_dynamic_qr_codes` (
  `id` int(10) UNSIGNED NOT NULL,
  `customer_id` int(11) DEFAULT NULL,
  `qr_link` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `dulux_2025_01`
--

CREATE TABLE `dulux_2025_01` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `po` varchar(100) DEFAULT NULL,
  `qty` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `unit_cost` decimal(15,6) NOT NULL DEFAULT 0.000000,
  `unit_price_total` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `total` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `year` smallint(5) UNSIGNED NOT NULL,
  `month` tinyint(3) UNSIGNED NOT NULL,
  `source_file` varchar(120) NOT NULL,
  `merged_rows` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `raw_rows` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`raw_rows`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `dulux_2025_02`
--

CREATE TABLE `dulux_2025_02` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `po` varchar(100) DEFAULT NULL,
  `qty` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `unit_cost` decimal(15,6) NOT NULL DEFAULT 0.000000,
  `unit_price_total` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `total` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `year` smallint(5) UNSIGNED NOT NULL,
  `month` tinyint(3) UNSIGNED NOT NULL,
  `source_file` varchar(120) NOT NULL,
  `merged_rows` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `raw_rows` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`raw_rows`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `dulux_2025_03`
--

CREATE TABLE `dulux_2025_03` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `po` varchar(100) DEFAULT NULL,
  `qty` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `unit_cost` decimal(15,6) NOT NULL DEFAULT 0.000000,
  `unit_price_total` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `total` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `year` smallint(5) UNSIGNED NOT NULL,
  `month` tinyint(3) UNSIGNED NOT NULL,
  `source_file` varchar(120) NOT NULL,
  `merged_rows` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `raw_rows` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`raw_rows`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `dulux_2025_04`
--

CREATE TABLE `dulux_2025_04` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `po` varchar(100) DEFAULT NULL,
  `qty` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `unit_cost` decimal(15,6) NOT NULL DEFAULT 0.000000,
  `unit_price_total` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `total` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `year` smallint(5) UNSIGNED NOT NULL,
  `month` tinyint(3) UNSIGNED NOT NULL,
  `source_file` varchar(120) NOT NULL,
  `merged_rows` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `raw_rows` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`raw_rows`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `dulux_2025_05`
--

CREATE TABLE `dulux_2025_05` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `po` varchar(100) DEFAULT NULL,
  `qty` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `unit_cost` decimal(15,6) NOT NULL DEFAULT 0.000000,
  `unit_price_total` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `total` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `year` smallint(5) UNSIGNED NOT NULL,
  `month` tinyint(3) UNSIGNED NOT NULL,
  `source_file` varchar(120) NOT NULL,
  `merged_rows` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `raw_rows` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`raw_rows`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `dulux_2025_06`
--

CREATE TABLE `dulux_2025_06` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `po` varchar(100) DEFAULT NULL,
  `qty` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `unit_cost` decimal(15,6) NOT NULL DEFAULT 0.000000,
  `unit_price_total` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `total` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `year` smallint(5) UNSIGNED NOT NULL,
  `month` tinyint(3) UNSIGNED NOT NULL,
  `source_file` varchar(120) NOT NULL,
  `merged_rows` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `raw_rows` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`raw_rows`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `dulux_2025_07`
--

CREATE TABLE `dulux_2025_07` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `po` varchar(100) DEFAULT NULL,
  `qty` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `unit_cost` decimal(15,6) NOT NULL DEFAULT 0.000000,
  `unit_price_total` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `total` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `year` smallint(5) UNSIGNED NOT NULL,
  `month` tinyint(3) UNSIGNED NOT NULL,
  `source_file` varchar(120) NOT NULL,
  `merged_rows` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `raw_rows` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`raw_rows`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `dulux_2025_08`
--

CREATE TABLE `dulux_2025_08` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `po` varchar(100) DEFAULT NULL,
  `qty` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `unit_cost` decimal(15,6) NOT NULL DEFAULT 0.000000,
  `unit_price_total` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `total` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `year` smallint(5) UNSIGNED NOT NULL,
  `month` tinyint(3) UNSIGNED NOT NULL,
  `source_file` varchar(120) NOT NULL,
  `merged_rows` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `raw_rows` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`raw_rows`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `dulux_2025_09`
--

CREATE TABLE `dulux_2025_09` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `po` varchar(100) DEFAULT NULL,
  `qty` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `unit_cost` decimal(15,6) NOT NULL DEFAULT 0.000000,
  `unit_price_total` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `total` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `year` smallint(5) UNSIGNED NOT NULL,
  `month` tinyint(3) UNSIGNED NOT NULL,
  `source_file` varchar(120) NOT NULL,
  `merged_rows` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `raw_rows` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`raw_rows`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `dulux_2025_10`
--

CREATE TABLE `dulux_2025_10` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `po` varchar(100) DEFAULT NULL,
  `qty` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `unit_cost` decimal(15,6) NOT NULL DEFAULT 0.000000,
  `unit_price_total` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `total` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `year` smallint(5) UNSIGNED NOT NULL,
  `month` tinyint(3) UNSIGNED NOT NULL,
  `source_file` varchar(120) NOT NULL,
  `merged_rows` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `raw_rows` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`raw_rows`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `dulux_2025_11`
--

CREATE TABLE `dulux_2025_11` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `po` varchar(100) DEFAULT NULL,
  `qty` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `unit_cost` decimal(15,6) NOT NULL DEFAULT 0.000000,
  `unit_price_total` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `total` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `year` smallint(5) UNSIGNED NOT NULL,
  `month` tinyint(3) UNSIGNED NOT NULL,
  `source_file` varchar(120) NOT NULL,
  `merged_rows` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `raw_rows` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`raw_rows`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `dulux_2025_12`
--

CREATE TABLE `dulux_2025_12` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `po` varchar(100) DEFAULT NULL,
  `qty` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `unit_cost` decimal(15,6) NOT NULL DEFAULT 0.000000,
  `unit_price_total` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `total` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `year` smallint(5) UNSIGNED NOT NULL,
  `month` tinyint(3) UNSIGNED NOT NULL,
  `source_file` varchar(120) NOT NULL,
  `merged_rows` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `raw_rows` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`raw_rows`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `dulux_2026_01`
--

CREATE TABLE `dulux_2026_01` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `po` varchar(100) DEFAULT NULL,
  `qty` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `unit_cost` decimal(15,6) NOT NULL DEFAULT 0.000000,
  `unit_price_total` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `total` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `year` smallint(5) UNSIGNED NOT NULL,
  `month` tinyint(3) UNSIGNED NOT NULL,
  `source_file` varchar(120) NOT NULL,
  `merged_rows` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `raw_rows` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`raw_rows`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `dulux_2026_02`
--

CREATE TABLE `dulux_2026_02` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `po` varchar(100) DEFAULT NULL,
  `qty` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `unit_cost` decimal(15,6) NOT NULL DEFAULT 0.000000,
  `unit_price_total` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `total` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `year` smallint(5) UNSIGNED NOT NULL,
  `month` tinyint(3) UNSIGNED NOT NULL,
  `source_file` varchar(120) NOT NULL,
  `merged_rows` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `raw_rows` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`raw_rows`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `dulux_2026_03`
--

CREATE TABLE `dulux_2026_03` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `po` varchar(100) DEFAULT NULL,
  `qty` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `unit_cost` decimal(15,6) NOT NULL DEFAULT 0.000000,
  `unit_price_total` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `total` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `year` smallint(5) UNSIGNED NOT NULL,
  `month` tinyint(3) UNSIGNED NOT NULL,
  `source_file` varchar(120) NOT NULL,
  `merged_rows` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `raw_rows` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`raw_rows`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `dulux_2026_04`
--

CREATE TABLE `dulux_2026_04` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `po` varchar(100) DEFAULT NULL,
  `qty` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `unit_cost` decimal(15,6) NOT NULL DEFAULT 0.000000,
  `unit_price_total` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `total` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `year` smallint(5) UNSIGNED NOT NULL,
  `month` tinyint(3) UNSIGNED NOT NULL,
  `source_file` varchar(120) NOT NULL,
  `merged_rows` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `raw_rows` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`raw_rows`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `dulux_2026_05`
--

CREATE TABLE `dulux_2026_05` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `po` varchar(100) DEFAULT NULL,
  `qty` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `unit_cost` decimal(15,6) NOT NULL DEFAULT 0.000000,
  `unit_price_total` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `total` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `year` smallint(5) UNSIGNED NOT NULL,
  `month` tinyint(3) UNSIGNED NOT NULL,
  `source_file` varchar(120) NOT NULL,
  `merged_rows` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `raw_rows` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`raw_rows`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `dulux_2026_06`
--

CREATE TABLE `dulux_2026_06` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `po` varchar(100) DEFAULT NULL,
  `qty` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `unit_cost` decimal(15,6) NOT NULL DEFAULT 0.000000,
  `unit_price_total` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `total` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `year` smallint(5) UNSIGNED NOT NULL,
  `month` tinyint(3) UNSIGNED NOT NULL,
  `source_file` varchar(120) NOT NULL,
  `merged_rows` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `raw_rows` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`raw_rows`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `dulux_2026_07`
--

CREATE TABLE `dulux_2026_07` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `po` varchar(100) DEFAULT NULL,
  `qty` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `unit_cost` decimal(15,6) NOT NULL DEFAULT 0.000000,
  `unit_price_total` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `total` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `year` smallint(5) UNSIGNED NOT NULL,
  `month` tinyint(3) UNSIGNED NOT NULL,
  `source_file` varchar(120) NOT NULL,
  `merged_rows` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `raw_rows` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`raw_rows`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `dulux_2026_08`
--

CREATE TABLE `dulux_2026_08` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `po` varchar(100) DEFAULT NULL,
  `qty` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `unit_cost` decimal(15,6) NOT NULL DEFAULT 0.000000,
  `unit_price_total` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `total` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `year` smallint(5) UNSIGNED NOT NULL,
  `month` tinyint(3) UNSIGNED NOT NULL,
  `source_file` varchar(120) NOT NULL,
  `merged_rows` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `raw_rows` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`raw_rows`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `dulux_2026_09`
--

CREATE TABLE `dulux_2026_09` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `po` varchar(100) DEFAULT NULL,
  `qty` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `unit_cost` decimal(15,6) NOT NULL DEFAULT 0.000000,
  `unit_price_total` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `total` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `year` smallint(5) UNSIGNED NOT NULL,
  `month` tinyint(3) UNSIGNED NOT NULL,
  `source_file` varchar(120) NOT NULL,
  `merged_rows` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `raw_rows` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`raw_rows`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `dulux_2026_10`
--

CREATE TABLE `dulux_2026_10` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `po` varchar(100) DEFAULT NULL,
  `qty` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `unit_cost` decimal(15,6) NOT NULL DEFAULT 0.000000,
  `unit_price_total` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `total` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `year` smallint(5) UNSIGNED NOT NULL,
  `month` tinyint(3) UNSIGNED NOT NULL,
  `source_file` varchar(120) NOT NULL,
  `merged_rows` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `raw_rows` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`raw_rows`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `dulux_combines`
--

CREATE TABLE `dulux_combines` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `po` varchar(100) NOT NULL,
  `qty` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `unit_cost_before` decimal(15,6) NOT NULL DEFAULT 0.000000,
  `total_total_before` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `additinal` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `unit_cost_after` decimal(15,6) NOT NULL DEFAULT 0.000000,
  `total_after` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `usd_unit_cost` decimal(15,6) NOT NULL DEFAULT 0.000000,
  `usd_total` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `comments` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `dulux_po_splits`
--

CREATE TABLE `dulux_po_splits` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `table_name` varchar(64) NOT NULL,
  `original_po` varchar(100) NOT NULL,
  `source_file` varchar(120) DEFAULT NULL,
  `original_row_id` bigint(20) UNSIGNED DEFAULT NULL,
  `splits` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`splits`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `dulux_row_verifications`
--

CREATE TABLE `dulux_row_verifications` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `table_name` varchar(64) NOT NULL,
  `original_row_id` bigint(20) UNSIGNED NOT NULL,
  `po` varchar(100) NOT NULL,
  `verified` tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `dulux_running_meter_updates`
--

CREATE TABLE `dulux_running_meter_updates` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `table_name` varchar(64) NOT NULL,
  `original_po` varchar(100) NOT NULL,
  `original_row_id` bigint(20) UNSIGNED DEFAULT NULL,
  `source_file` varchar(120) DEFAULT NULL,
  `qty` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `unit_cost` decimal(15,6) NOT NULL DEFAULT 0.000000,
  `unit_price_total` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `additional` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `total` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `duplicate_invoices`
--

CREATE TABLE `duplicate_invoices` (
  `id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `dynamic_qr_codes`
--

CREATE TABLE `dynamic_qr_codes` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `customer_id` varchar(255) NOT NULL,
  `order_id` varchar(255) NOT NULL,
  `encrypted_order_id` varchar(255) NOT NULL,
  `qr_type` enum('link','text','attachment') NOT NULL,
  `qr_data` text NOT NULL,
  `sku_id` varchar(255) DEFAULT NULL,
  `encrypted_sku_id` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `emails`
--

CREATE TABLE `emails` (
  `id` int(10) UNSIGNED NOT NULL,
  `to_ids` text DEFAULT NULL,
  `from_ids` text DEFAULT NULL,
  `cc_ids` text DEFAULT NULL,
  `bcc_ids` text DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `subject` varchar(255) DEFAULT NULL,
  `message_id` varchar(255) DEFAULT NULL,
  `text` text DEFAULT NULL,
  `html` longtext DEFAULT NULL,
  `attachments` text DEFAULT NULL,
  `folder` enum('inbox','sent','draft','trash') DEFAULT 'draft',
  `date` datetime DEFAULT NULL,
  `previous_folder` int(11) DEFAULT NULL,
  `seen` tinyint(4) DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `email_contacts`
--

CREATE TABLE `email_contacts` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(255) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `email_users`
--

CREATE TABLE `email_users` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `username` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `employee_reports`
--

CREATE TABLE `employee_reports` (
  `id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `erp_devices`
--

CREATE TABLE `erp_devices` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `device_uuid` char(36) NOT NULL,
  `device_name` varchar(255) DEFAULT NULL,
  `browser_name` varchar(255) DEFAULT NULL,
  `browser_version` varchar(255) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `user_agent_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`user_agent_data`)),
  `user_agent_brands` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`user_agent_brands`)),
  `user_agent_mobile` tinyint(1) DEFAULT NULL,
  `os_name` varchar(255) DEFAULT NULL,
  `os_version` varchar(255) DEFAULT NULL,
  `platform` varchar(255) DEFAULT NULL,
  `architecture` varchar(255) DEFAULT NULL,
  `hardware_concurrency` smallint(5) UNSIGNED DEFAULT NULL,
  `device_memory` decimal(8,2) DEFAULT NULL,
  `max_touch_points` smallint(5) UNSIGNED DEFAULT NULL,
  `screen_width` int(10) UNSIGNED DEFAULT NULL,
  `screen_height` int(10) UNSIGNED DEFAULT NULL,
  `screen_avail_width` int(10) UNSIGNED DEFAULT NULL,
  `screen_avail_height` int(10) UNSIGNED DEFAULT NULL,
  `screen_color_depth` smallint(5) UNSIGNED DEFAULT NULL,
  `screen_pixel_depth` smallint(5) UNSIGNED DEFAULT NULL,
  `device_pixel_ratio` decimal(8,4) DEFAULT NULL,
  `language` varchar(255) DEFAULT NULL,
  `languages` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`languages`)),
  `timezone` varchar(255) DEFAULT NULL,
  `timezone_offset` int(11) DEFAULT NULL,
  `cookie_enabled` tinyint(1) DEFAULT NULL,
  `online_status` tinyint(1) DEFAULT NULL,
  `do_not_track` varchar(255) DEFAULT NULL,
  `touch_support` tinyint(1) DEFAULT NULL,
  `pdf_viewer_enabled` tinyint(1) DEFAULT NULL,
  `local_storage_available` tinyint(1) DEFAULT NULL,
  `session_storage_available` tinyint(1) DEFAULT NULL,
  `webgl_available` tinyint(1) DEFAULT NULL,
  `webgl_renderer` varchar(255) DEFAULT NULL,
  `webgl_vendor` varchar(255) DEFAULT NULL,
  `device_signature` varchar(64) DEFAULT NULL,
  `last_change_meta` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`last_change_meta`)),
  `first_seen_at` timestamp NULL DEFAULT NULL,
  `last_seen_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `erp_login_sessions`
--

CREATE TABLE `erp_login_sessions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `device_id` bigint(20) UNSIGNED DEFAULT NULL,
  `session_id` varchar(191) DEFAULT NULL,
  `login_method` varchar(32) NOT NULL DEFAULT 'password',
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `login_at` timestamp NULL DEFAULT NULL,
  `logout_at` timestamp NULL DEFAULT NULL,
  `last_activity_at` timestamp NULL DEFAULT NULL,
  `status` varchar(32) NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `erp_reports`
--

CREATE TABLE `erp_reports` (
  `id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `estimate_invoice_details_query`
--

CREATE TABLE `estimate_invoice_details_query` (
  `id` int(10) UNSIGNED NOT NULL,
  `us_customer_order_id` int(11) DEFAULT NULL,
  `job_name` varchar(255) DEFAULT NULL,
  `job_type` varchar(255) DEFAULT NULL,
  `board_id` int(11) DEFAULT NULL,
  `bench_mark` varchar(255) DEFAULT NULL,
  `benchMark_sample` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `special_requirement` text DEFAULT NULL,
  `dimension` varchar(500) DEFAULT NULL,
  `image` varchar(200) DEFAULT NULL,
  `first` varchar(200) DEFAULT NULL,
  `glass` varchar(200) DEFAULT NULL,
  `bossing` varchar(100) DEFAULT NULL,
  `cut` varchar(100) DEFAULT NULL,
  `pasting` varchar(200) DEFAULT NULL,
  `color` varchar(100) DEFAULT NULL,
  `unit` varchar(50) DEFAULT NULL,
  `sku_name` longtext DEFAULT NULL,
  `sku_qty` longtext DEFAULT NULL,
  `sku_qty1` longtext DEFAULT NULL,
  `sku_qty2` longtext DEFAULT NULL,
  `sku_qty3` longtext DEFAULT NULL,
  `checkbox` int(11) DEFAULT 0,
  `no_of_qty` int(11) DEFAULT NULL,
  `sky_child` varchar(200) DEFAULT NULL,
  `area` varchar(100) DEFAULT NULL,
  `file` longtext DEFAULT NULL,
  `price1` varchar(200) DEFAULT NULL,
  `price2` varchar(200) DEFAULT NULL,
  `price3` varchar(200) DEFAULT NULL,
  `order_urgency` varchar(200) DEFAULT NULL,
  `child_resistant` varchar(200) DEFAULT NULL,
  `tear_notch` varchar(200) DEFAULT NULL,
  `zipper` varchar(200) DEFAULT NULL,
  `hanghole` varchar(200) DEFAULT NULL,
  `hole` varchar(50) DEFAULT NULL,
  `layer` varchar(200) DEFAULT NULL,
  `thickness` varchar(200) DEFAULT NULL,
  `layer_no` int(11) DEFAULT NULL,
  `type` int(11) DEFAULT NULL,
  `unit_cost1` varchar(200) DEFAULT NULL,
  `actual_cost1` varchar(200) DEFAULT NULL,
  `actual_cost2` varchar(200) DEFAULT NULL,
  `actual_cost3` varchar(200) DEFAULT NULL,
  `unit_cost2` varchar(200) DEFAULT NULL,
  `unit_cost3` varchar(200) DEFAULT NULL,
  `main_type` varchar(555) DEFAULT NULL,
  `extra_finishes` varchar(500) DEFAULT NULL,
  `barrier_material` varchar(500) DEFAULT NULL,
  `thickness_micro` varchar(500) DEFAULT NULL,
  `thickness_mil` varchar(500) DEFAULT NULL,
  `sample_img` longtext DEFAULT NULL,
  `direction` varchar(500) DEFAULT NULL,
  `core_dia` varchar(200) DEFAULT NULL,
  `lenght` varchar(200) DEFAULT NULL,
  `width` varchar(200) DEFAULT NULL,
  `height` varchar(200) DEFAULT NULL,
  `shipping` varchar(200) DEFAULT NULL,
  `time` varchar(200) DEFAULT NULL,
  `ups_service` varchar(200) DEFAULT NULL,
  `printing_option_check` longtext DEFAULT NULL,
  `shipping_charges` varchar(200) DEFAULT '0.',
  `process` int(11) DEFAULT 0,
  `no_of_label_per_roll` varchar(200) DEFAULT NULL,
  `label_type` int(11) DEFAULT NULL,
  `order_no` int(200) NOT NULL,
  `edit_type` int(11) NOT NULL DEFAULT 1,
  `product_cost` varchar(200) DEFAULT NULL,
  `shipment_cost_unit` varchar(200) DEFAULT NULL,
  `final_cost` varchar(200) DEFAULT NULL,
  `wps` varchar(200) DEFAULT NULL,
  `single_unit_weight` varchar(200) DEFAULT NULL,
  `log_detail` longtext DEFAULT NULL,
  `country_source_id` varchar(200) DEFAULT NULL,
  `sheet_ups` int(11) DEFAULT 6,
  `extra_prices` text DEFAULT NULL,
  `pr_total` text DEFAULT NULL,
  `xml_request` tinyint(4) NOT NULL DEFAULT 0,
  `dxf_file_path` longtext DEFAULT NULL,
  `dxf_file_path_2` longtext DEFAULT NULL,
  `dfx_firebase_file` longtext DEFAULT NULL,
  `query_project_name` varchar(255) DEFAULT NULL,
  `shipment_cost_per_kg` text DEFAULT NULL,
  `total_shipment_cost` text DEFAULT NULL,
  `product_cost_per_kg` text DEFAULT NULL,
  `total_product_cost` text DEFAULT NULL,
  `total_unit_price` text DEFAULT NULL,
  `premium_percentage` text DEFAULT NULL,
  `premium_amount` text DEFAULT NULL,
  `machineused` text DEFAULT NULL,
  `groupcheck` varchar(200) NOT NULL DEFAULT '',
  `old_suggested` varchar(255) DEFAULT NULL,
  `old_final_cost` varchar(255) DEFAULT NULL,
  `old_total` varchar(255) DEFAULT NULL,
  `plans` varchar(255) DEFAULT NULL,
  `die_length` decimal(20,0) DEFAULT NULL,
  `die_width` decimal(20,0) DEFAULT NULL,
  `dfx_firebase_file_2` longtext DEFAULT NULL,
  `processing` text DEFAULT NULL,
  `rec_die` longtext DEFAULT NULL,
  `sample_create` varchar(200) DEFAULT NULL,
  `cad_no` varchar(200) DEFAULT NULL,
  `pdf_id` int(11) DEFAULT NULL,
  `old_suggested_price` longtext DEFAULT NULL,
  `old_detail_id` int(11) DEFAULT NULL,
  `estimate_tier` int(11) DEFAULT NULL,
  `previous_finishes` text DEFAULT NULL,
  `previous_length_width_height` varchar(255) DEFAULT NULL,
  `weight_calculate_other` varchar(255) DEFAULT NULL,
  `dxf_file_path_3` longtext DEFAULT NULL,
  `dfx_firebase_file_3` longtext DEFAULT NULL,
  `dxf_file_path_4` longtext DEFAULT NULL,
  `dfx_firebase_file_4` longtext DEFAULT NULL,
  `startup_charges` varchar(100) NOT NULL DEFAULT '0',
  `referral_unitprice` text DEFAULT NULL,
  `referral_totalprice` text DEFAULT NULL,
  `maximum_roll_dia` varchar(20) DEFAULT NULL,
  `old_micron` int(11) DEFAULT NULL,
  `old_area` float DEFAULT NULL,
  `production_country` int(11) DEFAULT NULL,
  `final_unit_price1` varchar(20) DEFAULT NULL,
  `final_unit_price2` varchar(20) DEFAULT NULL,
  `final_unit_price3` varchar(20) DEFAULT NULL,
  `final_price1` varchar(20) DEFAULT NULL,
  `final_price2` varchar(20) DEFAULT NULL,
  `final_price3` varchar(20) DEFAULT NULL,
  `referral_percentage` varchar(20) DEFAULT NULL,
  `print_machine` varchar(100) DEFAULT NULL,
  `area_required` tinyint(1) NOT NULL DEFAULT 0,
  `area_auto` tinyint(1) NOT NULL DEFAULT 0,
  `dim_after_process` varchar(50) DEFAULT NULL,
  `process_auto` tinyint(1) NOT NULL DEFAULT 0,
  `zoho_ref_id` varchar(50) DEFAULT NULL,
  `design_id` int(11) DEFAULT NULL,
  `previous_order_ref` varchar(50) DEFAULT NULL,
  `credit_unitprice` varchar(50) DEFAULT NULL,
  `credit_totalprice` varchar(50) DEFAULT NULL,
  `selected_tier` varchar(255) DEFAULT NULL,
  `discount_on_ecomm` varchar(200) DEFAULT NULL,
  `reprint_order_id` int(11) DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `same_qty_found` text DEFAULT NULL,
  `dimensions_1dp` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `exhibitions`
--

CREATE TABLE `exhibitions` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(200) DEFAULT NULL,
  `from` date DEFAULT NULL,
  `end` date DEFAULT NULL,
  `status` int(11) DEFAULT 1,
  `cat_id` int(11) DEFAULT NULL,
  `logo` longtext DEFAULT NULL,
  `address` varchar(200) DEFAULT NULL,
  `whatsapp_group_id` varchar(255) DEFAULT '120363147857221508',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `dev` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `exhibition_csv_uploads`
--

CREATE TABLE `exhibition_csv_uploads` (
  `id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `exhibition_details`
--

CREATE TABLE `exhibition_details` (
  `id` int(10) UNSIGNED NOT NULL,
  `p_id` int(11) DEFAULT NULL,
  `name` varchar(200) DEFAULT NULL,
  `email` varchar(200) DEFAULT NULL,
  `business_address` varchar(200) DEFAULT NULL,
  `phone_number` varchar(200) DEFAULT NULL,
  `image` longtext DEFAULT NULL,
  `company_name` varchar(200) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `back_image` longtext DEFAULT NULL,
  `v_id` varchar(255) DEFAULT NULL,
  `front_img_url` text DEFAULT NULL,
  `back_img_url` text DEFAULT NULL,
  `front_img_AI_data` text DEFAULT NULL,
  `back_img_ai_data` text DEFAULT NULL,
  `f_name` varchar(200) DEFAULT NULL,
  `l_name` varchar(200) DEFAULT NULL,
  `company_address` text DEFAULT NULL,
  `mobile_no` varchar(20) DEFAULT NULL,
  `whatsApp_no` varchar(20) DEFAULT NULL,
  `position_in_company` text DEFAULT NULL,
  `contact_by` text DEFAULT NULL,
  `refer_status` int(11) DEFAULT NULL,
  `r_name` varchar(255) DEFAULT NULL,
  `r_mobile` varchar(200) DEFAULT NULL,
  `lat` double DEFAULT NULL,
  `lng` double DEFAULT NULL,
  `step_no` int(11) DEFAULT NULL,
  `vf_status` varchar(200) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `interested_products` longtext DEFAULT NULL,
  `product_category` longtext DEFAULT NULL,
  `sample_to_customer` longtext DEFAULT NULL,
  `sample_from_customer` longtext DEFAULT NULL,
  `r_email` longtext DEFAULT NULL,
  `assign_id` int(11) DEFAULT NULL,
  `status_message` int(11) DEFAULT 0,
  `user_id` int(11) DEFAULT NULL,
  `status` int(11) DEFAULT 1,
  `create_whatsapp_group` int(11) DEFAULT NULL,
  `group_id` varchar(60) DEFAULT NULL,
  `is_important` int(11) DEFAULT 0,
  `json_data` longtext DEFAULT NULL,
  `website` varchar(255) DEFAULT NULL,
  `customer_id` int(11) DEFAULT NULL,
  `zoho_ref_type` varchar(200) DEFAULT NULL,
  `zoho_ref_id` varchar(200) DEFAULT NULL,
  `assign_zoho` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `exhibition_detail_statuses`
--

CREATE TABLE `exhibition_detail_statuses` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `active` int(11) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `exhibition_products`
--

CREATE TABLE `exhibition_products` (
  `id` int(10) UNSIGNED NOT NULL,
  `category_id` int(11) DEFAULT NULL,
  `name` varchar(255) DEFAULT NULL,
  `attachments` longtext DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `exhibition_product_categories`
--

CREATE TABLE `exhibition_product_categories` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `exhibition_reports`
--

CREATE TABLE `exhibition_reports` (
  `id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `exhibition_visitor_positions`
--

CREATE TABLE `exhibition_visitor_positions` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `expense_heads`
--

CREATE TABLE `expense_heads` (
  `id` int(10) UNSIGNED NOT NULL,
  `expense_name` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `account` int(11) DEFAULT NULL,
  `status` varchar(255) NOT NULL DEFAULT 'enable',
  `odoo_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `facilities`
--

CREATE TABLE `facilities` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `code` varchar(50) NOT NULL,
  `name` varchar(255) NOT NULL,
  `region` enum('china','usa') NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `sort_order` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `country_id` int(11) DEFAULT NULL,
  `production_flow_system_id` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `facility_wise_orders`
--

CREATE TABLE `facility_wise_orders` (
  `id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `failed_jobs`
--

CREATE TABLE `failed_jobs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `uuid` varchar(255) NOT NULL,
  `connection` text NOT NULL,
  `queue` text NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `file_types`
--

CREATE TABLE `file_types` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `processing_file_id` varchar(200) DEFAULT NULL,
  `type` varchar(200) DEFAULT NULL,
  `zoho_ref_id` varchar(255) DEFAULT NULL,
  `color` varchar(255) DEFAULT NULL,
  `color_wing_ref_id` int(11) DEFAULT NULL,
  `sub_names` varchar(200) DEFAULT NULL,
  `type_name` varchar(50) DEFAULT NULL,
  `production_flow_system_id` varchar(50) DEFAULT NULL,
  `alt_name` varchar(20) DEFAULT NULL,
  `pricing_model` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `finishing_attributes`
--

CREATE TABLE `finishing_attributes` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(255) DEFAULT NULL,
  `type` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `attr_name` varchar(255) DEFAULT NULL,
  `class_name` varchar(200) DEFAULT NULL,
  `save_column_name` varchar(500) DEFAULT NULL,
  `folding_piriority` int(11) DEFAULT NULL,
  `default_piriority` int(11) DEFAULT NULL,
  `production_flow_system_id` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `finishing_categories`
--

CREATE TABLE `finishing_categories` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `finishing_category_tags`
--

CREATE TABLE `finishing_category_tags` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `finishing_options`
--

CREATE TABLE `finishing_options` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(255) DEFAULT NULL,
  `category_tag` int(11) NOT NULL DEFAULT 0,
  `finishing_attribute` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `file_type` int(11) DEFAULT NULL,
  `value` varchar(200) DEFAULT NULL,
  `save_attribute` varchar(200) DEFAULT NULL,
  `class_name` varchar(200) DEFAULT NULL,
  `select_type` enum('selected','permanent_selected') DEFAULT NULL,
  `input` varchar(200) DEFAULT '0',
  `type` varchar(200) DEFAULT NULL,
  `order_no` int(200) DEFAULT NULL,
  `startup_price` int(11) DEFAULT NULL,
  `unit_price` int(11) DEFAULT NULL,
  `sheet_price` int(11) DEFAULT NULL,
  `sqm_price` int(11) DEFAULT NULL,
  `pricing` tinyint(1) NOT NULL DEFAULT 0,
  `p_finish_id` varchar(200) DEFAULT NULL,
  `show_type` varchar(200) DEFAULT NULL,
  `cost_type` varchar(255) DEFAULT NULL,
  `dev_name` varchar(255) DEFAULT NULL,
  `old_name` varchar(255) DEFAULT NULL,
  `status_active` int(11) NOT NULL DEFAULT 1,
  `show_name` varchar(200) DEFAULT NULL,
  `color_wing_ref_id` int(11) DEFAULT NULL,
  `category_id` int(11) DEFAULT NULL,
  `china_name` varchar(100) DEFAULT NULL,
  `china_id` int(11) DEFAULT NULL,
  `old_dev_name` varchar(50) DEFAULT NULL,
  `old_dev_name2` varchar(50) DEFAULT NULL,
  `old_dev_name3` varchar(50) DEFAULT NULL,
  `production_flow_system_id` varchar(50) DEFAULT NULL,
  `display_name` varchar(200) DEFAULT NULL,
  `finish_name_old` varchar(100) DEFAULT NULL,
  `default_child_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `finishing_options1`
--

CREATE TABLE `finishing_options1` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(255) DEFAULT NULL,
  `category_tag` int(11) NOT NULL DEFAULT 0,
  `finishing_attribute` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `file_type` int(11) DEFAULT NULL,
  `value` varchar(200) DEFAULT NULL,
  `save_attribute` varchar(200) DEFAULT NULL,
  `class_name` varchar(200) DEFAULT NULL,
  `select_type` enum('selected','permanent_selected') DEFAULT NULL,
  `input` varchar(200) DEFAULT '0',
  `type` varchar(200) DEFAULT NULL,
  `order_no` int(200) DEFAULT NULL,
  `startup_price` int(11) DEFAULT NULL,
  `unit_price` int(11) DEFAULT NULL,
  `sheet_price` int(11) DEFAULT NULL,
  `sqm_price` int(11) DEFAULT NULL,
  `pricing` tinyint(1) NOT NULL DEFAULT 0,
  `p_finish_id` varchar(200) DEFAULT NULL,
  `show_type` varchar(200) DEFAULT NULL,
  `cost_type` varchar(255) DEFAULT NULL,
  `dev_name` varchar(255) DEFAULT NULL,
  `old_name` varchar(255) DEFAULT NULL,
  `status_active` int(11) NOT NULL DEFAULT 1,
  `show_name` varchar(200) DEFAULT NULL,
  `color_wing_ref_id` int(11) DEFAULT NULL,
  `category_id` int(11) DEFAULT NULL,
  `china_name` varchar(100) DEFAULT NULL,
  `china_id` int(11) DEFAULT NULL,
  `old_dev_name` varchar(50) DEFAULT NULL,
  `old_dev_name2` varchar(50) DEFAULT NULL,
  `old_dev_name3` varchar(50) DEFAULT NULL,
  `production_flow_system_id` varchar(50) DEFAULT NULL,
  `display_name` varchar(200) DEFAULT NULL,
  `finish_name_old` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `finishing_option_filetypes`
--

CREATE TABLE `finishing_option_filetypes` (
  `id` int(10) UNSIGNED NOT NULL,
  `finishing_option_id` int(11) DEFAULT NULL,
  `file_type_id` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `finishing_source_prices`
--

CREATE TABLE `finishing_source_prices` (
  `id` int(10) UNSIGNED NOT NULL,
  `country_source_id` int(11) DEFAULT NULL,
  `finishing_id` int(11) DEFAULT NULL,
  `sqm_price` varchar(255) DEFAULT NULL,
  `unit_price` varchar(255) DEFAULT NULL,
  `sheet_price` varchar(255) DEFAULT NULL,
  `startup_price` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `type` varchar(255) NOT NULL DEFAULT 'finishes',
  `kg_price` varchar(255) DEFAULT NULL,
  `machine_id` int(11) DEFAULT NULL,
  `startup_hours` varchar(255) DEFAULT NULL,
  `machine_price_per_hour` varchar(255) DEFAULT NULL,
  `running_meter_per_hour` varchar(255) DEFAULT NULL,
  `qty_per_hour` varchar(255) DEFAULT NULL,
  `click_price` varchar(200) DEFAULT NULL,
  `running_meter_price` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `finishing_us_customer_order_details`
--

CREATE TABLE `finishing_us_customer_order_details` (
  `id` int(10) UNSIGNED NOT NULL,
  `us_customer_order_detail_id` int(11) DEFAULT NULL,
  `finishing_id` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `fix_charges`
--

CREATE TABLE `fix_charges` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(255) DEFAULT NULL,
  `percentage` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `key_name` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `follow_up_quotes`
--

CREATE TABLE `follow_up_quotes` (
  `id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `general_expenses`
--

CREATE TABLE `general_expenses` (
  `id` int(10) UNSIGNED NOT NULL,
  `remarks` text DEFAULT NULL,
  `status` varchar(255) DEFAULT '0',
  `type` varchar(50) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `general_expense_details`
--

CREATE TABLE `general_expense_details` (
  `id` int(10) UNSIGNED NOT NULL,
  `narration` varchar(200) NOT NULL,
  `expense_id` int(11) DEFAULT NULL,
  `expense_name` varchar(200) DEFAULT NULL,
  `amount` double NOT NULL,
  `general_expense_id` int(11) NOT NULL,
  `image` varchar(255) NOT NULL,
  `date` date DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `general_gate_passes`
--

CREATE TABLE `general_gate_passes` (
  `id` int(10) UNSIGNED NOT NULL,
  `to_name` varchar(255) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `date` date DEFAULT NULL,
  `status` int(11) DEFAULT NULL,
  `factory_id` int(11) DEFAULT NULL,
  `driver_name` varchar(255) DEFAULT NULL,
  `print_times` int(11) DEFAULT 0,
  `approve` varchar(255) DEFAULT 'no',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `mobile` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `general_gate_passes_details`
--

CREATE TABLE `general_gate_passes_details` (
  `id` int(10) UNSIGNED NOT NULL,
  `general_gate_passes_id` int(11) DEFAULT NULL,
  `item_name` varchar(255) DEFAULT NULL,
  `item_detail` varchar(255) DEFAULT NULL,
  `cart_qty` double DEFAULT NULL,
  `total_qty` double DEFAULT NULL,
  `unit` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `holidays`
--

CREATE TABLE `holidays` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(255) DEFAULT NULL,
  `date` date DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `home_page_apps`
--

CREATE TABLE `home_page_apps` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(200) DEFAULT NULL,
  `image` longtext DEFAULT NULL,
  `url` varchar(200) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `hp_indigo_pricings`
--

CREATE TABLE `hp_indigo_pricings` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `material` varchar(255) NOT NULL,
  `min` int(11) NOT NULL,
  `max` int(11) DEFAULT NULL,
  `price` decimal(6,2) NOT NULL,
  `min_gram` int(11) DEFAULT NULL,
  `max_gram` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `type` varchar(50) DEFAULT NULL,
  `starting_price` decimal(6,2) DEFAULT NULL,
  `size_from` int(11) DEFAULT NULL,
  `size_to` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `hrm_attendances`
--

CREATE TABLE `hrm_attendances` (
  `id` int(10) UNSIGNED NOT NULL,
  `attendance_taker` int(11) DEFAULT NULL,
  `employee_id` int(11) DEFAULT NULL,
  `employee_name` varchar(255) DEFAULT NULL,
  `punch_miss` int(11) NOT NULL DEFAULT 0,
  `working_at` varchar(255) DEFAULT NULL,
  `attendance_date` text DEFAULT NULL,
  `reference_id` int(11) DEFAULT NULL,
  `reference_table` text DEFAULT NULL,
  `roster_shift` text DEFAULT NULL,
  `status` varchar(10) DEFAULT NULL,
  `shift` varchar(255) DEFAULT NULL,
  `punch_time` timestamp NULL DEFAULT NULL,
  `check_status` int(11) DEFAULT NULL,
  `time_in` text DEFAULT NULL,
  `time_out` text DEFAULT NULL,
  `attachment` varchar(255) DEFAULT NULL,
  `reminder` int(11) DEFAULT 0,
  `del_status` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `hrm_leave_applications`
--

CREATE TABLE `hrm_leave_applications` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `type` varchar(255) DEFAULT NULL,
  `from` date DEFAULT NULL,
  `to` date DEFAULT NULL,
  `attachment` text DEFAULT NULL,
  `status` tinyint(4) DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `reason` text DEFAULT NULL,
  `paid_leaves` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `imp_urls`
--

CREATE TABLE `imp_urls` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(200) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `sort_order` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `integration_oauth_accounts`
--

CREATE TABLE `integration_oauth_accounts` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `provider` varchar(50) NOT NULL,
  `access_token` longtext DEFAULT NULL,
  `refresh_token` longtext DEFAULT NULL,
  `access_token_expires_at` timestamp NULL DEFAULT NULL,
  `accounts_domain` varchar(255) DEFAULT NULL,
  `scopes` text DEFAULT NULL,
  `metadata` longtext DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `inventory_stock`
--

CREATE TABLE `inventory_stock` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `mold_id` bigint(20) UNSIGNED NOT NULL,
  `on_hand_quantity` int(11) NOT NULL DEFAULT 0,
  `reserved_quantity` int(11) NOT NULL DEFAULT 0,
  `available_quantity` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `inventory_transactions`
--

CREATE TABLE `inventory_transactions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `transaction_date` datetime NOT NULL,
  `mold_id` bigint(20) UNSIGNED NOT NULL,
  `transaction_type` enum('stock_in','reservation','reservation_release','consumption','adjustment') NOT NULL,
  `reference_number` varchar(255) DEFAULT NULL,
  `customer_id` bigint(20) UNSIGNED DEFAULT NULL,
  `order_id` bigint(20) UNSIGNED DEFAULT NULL,
  `quantity` int(11) NOT NULL,
  `balance_before` int(11) NOT NULL,
  `balance_after` int(11) NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `invoices`
--

CREATE TABLE `invoices` (
  `id` int(10) UNSIGNED NOT NULL,
  `customer_id` int(11) NOT NULL,
  `ship_to` int(11) DEFAULT NULL,
  `date` timestamp NULL DEFAULT NULL,
  `inv_type` varchar(100) DEFAULT NULL,
  `sale_person` varchar(255) DEFAULT NULL,
  `sale_rep` int(11) DEFAULT NULL,
  `po_num` varchar(255) DEFAULT NULL,
  `ship_via` varchar(255) DEFAULT NULL,
  `sub_total` float NOT NULL,
  `tax_per` float DEFAULT 0,
  `tax` float DEFAULT 0,
  `discount_amount` float DEFAULT 0,
  `total` float NOT NULL,
  `terms` text DEFAULT NULL,
  `parent_id` int(11) DEFAULT NULL,
  `payment_transfer` int(11) DEFAULT NULL,
  `attach_proof` varchar(200) DEFAULT NULL,
  `Refrense_number` varchar(200) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `status` int(11) NOT NULL DEFAULT 0,
  `payment_status_detail_id` int(11) DEFAULT NULL,
  `payment_link` varchar(200) DEFAULT NULL,
  `link_id` varchar(200) DEFAULT NULL,
  `json` longtext DEFAULT NULL,
  `stripe_charged_fee` varchar(200) DEFAULT NULL,
  `detail` varchar(200) DEFAULT NULL,
  `description` varchar(200) DEFAULT NULL,
  `estimate_id` int(11) DEFAULT NULL,
  `oddo_inv_ref` varchar(200) DEFAULT NULL,
  `inv_amount` varchar(200) DEFAULT NULL,
  `img` varchar(555) DEFAULT NULL,
  `odoo_id` int(11) DEFAULT NULL,
  `banks` int(11) DEFAULT 1,
  `payment_terms` text DEFAULT NULL,
  `is_clear` tinyint(1) NOT NULL DEFAULT 0,
  `delete_status` tinyint(4) DEFAULT NULL,
  `invoice_type` int(11) NOT NULL DEFAULT 0,
  `p_id` int(11) DEFAULT NULL,
  `zoho_ref_type` varchar(255) DEFAULT NULL,
  `zoho_ref_id` varchar(255) DEFAULT NULL,
  `sync` tinyint(1) NOT NULL DEFAULT 1,
  `inv_status` tinyint(1) NOT NULL DEFAULT 0,
  `payment_status` int(11) DEFAULT NULL,
  `has_zoho_owner` tinyint(1) NOT NULL DEFAULT 1,
  `exwork` varchar(10) NOT NULL DEFAULT '0',
  `shipping` float NOT NULL DEFAULT 0,
  `zoho_ref_id_for_shipment_charges` varchar(200) DEFAULT NULL,
  `odoo_status` int(11) NOT NULL DEFAULT 0,
  `ups_shipment_service_id` int(11) DEFAULT NULL,
  `tags` int(11) DEFAULT NULL,
  `ref_invoice` int(11) DEFAULT NULL,
  `referral_percentage` double DEFAULT NULL,
  `last_production_time` timestamp NULL DEFAULT NULL,
  `odoo_total` int(11) DEFAULT NULL,
  `commission_amount` int(11) DEFAULT NULL,
  `commision_percentage` varchar(200) DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `download` tinyint(1) NOT NULL DEFAULT 0,
  `superseded_at` timestamp NULL DEFAULT NULL,
  `superseded_by_qcr_id` bigint(20) UNSIGNED DEFAULT NULL,
  `sample` tinyint(1) NOT NULL DEFAULT 0,
  `manual_cancel_tag` tinyint(1) DEFAULT NULL,
  `manually_paid` tinyint(1) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `invoices_to_delete`
--

CREATE TABLE `invoices_to_delete` (
  `id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `invoice_adjustments`
--

CREATE TABLE `invoice_adjustments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `invoice_id` bigint(20) UNSIGNED NOT NULL,
  `adjustment_type` tinyint(3) UNSIGNED NOT NULL COMMENT '1=Discount (-), 2=Expedite/Shipment Charges (+)',
  `line_items` longtext DEFAULT NULL,
  `amount` decimal(12,2) NOT NULL,
  `total` decimal(12,2) DEFAULT NULL,
  `remaining` decimal(12,2) DEFAULT NULL,
  `attachment` text DEFAULT NULL,
  `comments` text DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `approved_by` bigint(20) UNSIGNED DEFAULT NULL,
  `status` tinyint(3) UNSIGNED NOT NULL DEFAULT 0 COMMENT '0=pending,1=rejected,2=approved',
  `approval_sequence` text DEFAULT NULL,
  `current_step` tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `approval_log` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `invoice_change_requests`
--

CREATE TABLE `invoice_change_requests` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `invoice_id` bigint(20) UNSIGNED NOT NULL,
  `submitted_by` bigint(20) UNSIGNED DEFAULT NULL,
  `changing_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`changing_data`)),
  `summary` varchar(500) DEFAULT NULL,
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `approved_by` bigint(20) UNSIGNED DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `reject_reason` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `invoice_details`
--

CREATE TABLE `invoice_details` (
  `id` int(10) UNSIGNED NOT NULL,
  `invoice_id` int(11) NOT NULL,
  `heading` text DEFAULT NULL,
  `detail` longtext DEFAULT NULL,
  `unit_quantity` float DEFAULT NULL,
  `json` longtext DEFAULT NULL,
  `unit_price` float DEFAULT NULL,
  `line_total` float DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `query_detail_id` int(11) DEFAULT NULL,
  `pdf_id` int(11) DEFAULT NULL,
  `pdf_status` int(11) DEFAULT 0,
  `odoo_id` int(11) DEFAULT NULL,
  `order_no` int(12) NOT NULL DEFAULT 0,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `dieline_status` int(11) NOT NULL DEFAULT 1,
  `dieline_link` longtext DEFAULT NULL,
  `p_id` int(11) DEFAULT NULL,
  `query_type_id` int(11) DEFAULT NULL,
  `zoho_ref_id` varchar(255) DEFAULT NULL,
  `cad_no` int(11) DEFAULT NULL,
  `die_cad_no` varchar(200) DEFAULT NULL,
  `ship_to` int(11) DEFAULT NULL,
  `selectedtier` varchar(200) DEFAULT NULL,
  `air` int(11) NOT NULL DEFAULT 0,
  `occean` int(11) NOT NULL DEFAULT 0,
  `weight` varchar(200) DEFAULT NULL,
  `shipping` float DEFAULT 0,
  `air_shipment_price` float NOT NULL DEFAULT 0,
  `occean_shipment_price` float NOT NULL DEFAULT 0,
  `per_kg_cost_air` float NOT NULL DEFAULT 0,
  `per_kg_cost_occean` float NOT NULL DEFAULT 0,
  `cal_per_kg_cost_air` float NOT NULL DEFAULT 0,
  `cal_per_kg_cost_occean` float NOT NULL DEFAULT 0,
  `flat_ship` varchar(255) DEFAULT NULL,
  `type` varchar(200) DEFAULT NULL,
  `expected_country` varchar(200) DEFAULT NULL,
  `plan_id` int(11) DEFAULT NULL,
  `volumatic_weight` varchar(200) DEFAULT NULL,
  `simple_weight` varchar(200) DEFAULT NULL,
  `referral_percentage` varchar(200) DEFAULT NULL,
  `print_machine` varchar(20) DEFAULT NULL,
  `plan_name` varchar(50) DEFAULT NULL,
  `air_time` varchar(70) DEFAULT NULL,
  `ocean_time` varchar(70) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `invoice_discounts`
--

CREATE TABLE `invoice_discounts` (
  `id` int(10) UNSIGNED NOT NULL,
  `invoice_id` int(11) DEFAULT NULL,
  `discount_amount` int(11) DEFAULT NULL,
  `comments` text DEFAULT NULL,
  `attachment` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 0,
  `approved_by` int(11) DEFAULT NULL,
  `remaining` varchar(50) DEFAULT NULL,
  `total` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `invoice_layouts`
--

CREATE TABLE `invoice_layouts` (
  `id` int(10) UNSIGNED NOT NULL,
  `query_id` int(11) DEFAULT NULL,
  `tier` int(11) DEFAULT NULL,
  `CutSheetSize` varchar(255) DEFAULT NULL,
  `Copies` int(11) DEFAULT NULL,
  `CuttingLength` varchar(255) DEFAULT NULL,
  `CreasingLength` varchar(255) DEFAULT NULL,
  `SheetUsage` varchar(255) DEFAULT NULL,
  `WastageCopies` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `invoice_id` int(11) DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `plan_id` int(11) DEFAULT NULL,
  `project_id` int(11) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `Workstyle` varchar(255) DEFAULT NULL,
  `PerforationLength` varchar(255) DEFAULT NULL,
  `TotalStationsCount` varchar(255) DEFAULT NULL,
  `same_die` varchar(255) DEFAULT NULL,
  `layout` text DEFAULT NULL,
  `copy_from` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `invoice_payments`
--

CREATE TABLE `invoice_payments` (
  `id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `invoice_payment_chases`
--

CREATE TABLE `invoice_payment_chases` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `invoice_id` bigint(20) UNSIGNED NOT NULL,
  `order_id` bigint(20) UNSIGNED DEFAULT NULL,
  `sale_rep_id` bigint(20) UNSIGNED DEFAULT NULL,
  `status` varchar(32) NOT NULL DEFAULT 'open',
  `promised_pay_date` date DEFAULT NULL,
  `next_ask_at` date DEFAULT NULL,
  `unanswered_chase_count` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `last_notified_at` timestamp NULL DEFAULT NULL,
  `last_sales_note` text DEFAULT NULL,
  `last_ai_response` text DEFAULT NULL,
  `last_ai_flagged` tinyint(1) NOT NULL DEFAULT 0,
  `closed_at` timestamp NULL DEFAULT NULL,
  `close_reason` varchar(32) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `invoice_payment_chase_logs`
--

CREATE TABLE `invoice_payment_chase_logs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `chase_id` bigint(20) UNSIGNED NOT NULL,
  `action` varchar(32) NOT NULL,
  `meta` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`meta`)),
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `invoice_payment_heads`
--

CREATE TABLE `invoice_payment_heads` (
  `id` int(10) UNSIGNED NOT NULL,
  `attachment` longtext DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `total_amount` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `customer_id` int(11) DEFAULT NULL,
  `type` varchar(50) DEFAULT NULL,
  `date` date DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `memo` varchar(200) DEFAULT NULL,
  `customer_payment_method_id` int(11) DEFAULT NULL,
  `odoo_id` int(11) DEFAULT NULL,
  `is_verified` tinyint(1) NOT NULL DEFAULT 0,
  `verified_by` bigint(20) UNSIGNED DEFAULT NULL,
  `verified_at` timestamp NULL DEFAULT NULL,
  `sale_rep` int(11) DEFAULT NULL,
  `attachment_odoo_id` int(11) DEFAULT NULL,
  `commision_month` varchar(255) DEFAULT NULL,
  `manually_paid` tinyint(1) DEFAULT NULL,
  `payment_sale_rep` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `invoice_placed_objects`
--

CREATE TABLE `invoice_placed_objects` (
  `id` int(10) UNSIGNED NOT NULL,
  `xml_layout_id` int(11) DEFAULT NULL,
  `ProductID` varchar(255) DEFAULT NULL,
  `tier` int(11) DEFAULT NULL,
  `ComponentName` varchar(255) DEFAULT NULL,
  `Ups` int(11) DEFAULT NULL,
  `AreaUsage` float DEFAULT NULL,
  `RequiredCopies` int(11) DEFAULT NULL,
  `ProducedCopies` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `order_no` int(11) DEFAULT NULL,
  `sku_id` int(11) DEFAULT NULL,
  `invoice_id` int(11) DEFAULT NULL,
  `plan_color` varchar(50) DEFAULT NULL,
  `order_sku_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `invoice_plans`
--

CREATE TABLE `invoice_plans` (
  `id` int(10) UNSIGNED NOT NULL,
  `query_id` int(11) DEFAULT NULL,
  `xml_text` longtext DEFAULT NULL,
  `xml_link` varchar(255) DEFAULT NULL,
  `pdf_link` varchar(255) DEFAULT NULL,
  `pdt_link` varchar(255) DEFAULT NULL,
  `layouts_png` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `invoice_id` int(11) DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `tier` int(11) DEFAULT NULL,
  `plan_id` int(11) DEFAULT NULL,
  `xml_name` varchar(255) DEFAULT NULL,
  `machine_id` varchar(255) DEFAULT NULL,
  `plan_method` varchar(200) NOT NULL,
  `status` int(11) NOT NULL DEFAULT 0,
  `xml_file_name` varchar(200) DEFAULT NULL,
  `finish_time` timestamp NULL DEFAULT NULL,
  `out_xml_fail_count` int(11) DEFAULT 0,
  `in_xml_fail_count` int(11) DEFAULT 0,
  `active` int(11) DEFAULT 1,
  `layouts_dxf` text DEFAULT NULL,
  `retry_start_time` timestamp NULL DEFAULT NULL,
  `post` int(11) DEFAULT 0,
  `timezone` int(11) DEFAULT NULL,
  `processing_type` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `invoice_reports`
--

CREATE TABLE `invoice_reports` (
  `id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `invoice_weekly_pos`
--

CREATE TABLE `invoice_weekly_pos` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `ref_id` int(11) NOT NULL,
  `year` int(11) NOT NULL,
  `week_number` int(11) NOT NULL,
  `week_start_date` date NOT NULL,
  `week_end_date` date NOT NULL,
  `date` date NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `invoice_weekly_pos_copy`
--

CREATE TABLE `invoice_weekly_pos_copy` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `ref_id` int(11) NOT NULL,
  `year` int(11) NOT NULL,
  `week_number` int(11) NOT NULL,
  `week_start_date` date NOT NULL,
  `week_end_date` date NOT NULL,
  `date` date NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `invoice_weekly_po_details`
--

CREATE TABLE `invoice_weekly_po_details` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `invoice_weekly_po_id` int(11) NOT NULL,
  `invoice_id` int(11) DEFAULT NULL,
  `detail_id` int(11) DEFAULT NULL,
  `type` varchar(100) DEFAULT NULL,
  `detail` longtext DEFAULT NULL,
  `unit_cost` varchar(50) DEFAULT NULL,
  `qty` int(11) DEFAULT NULL,
  `line_total` varchar(50) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `invoice_weekly_po_details_copy`
--

CREATE TABLE `invoice_weekly_po_details_copy` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `invoice_weekly_po_id` int(11) NOT NULL,
  `invoice_id` int(11) DEFAULT NULL,
  `detail_id` int(11) DEFAULT NULL,
  `type` varchar(100) DEFAULT NULL,
  `detail` longtext DEFAULT NULL,
  `unit_cost` varchar(50) DEFAULT NULL,
  `qty` int(11) DEFAULT NULL,
  `line_total` varchar(50) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `inv_payment_links`
--

CREATE TABLE `inv_payment_links` (
  `id` int(10) UNSIGNED NOT NULL,
  `inv_id` int(11) DEFAULT NULL,
  `payment_link` varchar(255) DEFAULT NULL,
  `link_id` varchar(255) DEFAULT NULL,
  `json` varchar(285) DEFAULT NULL,
  `stripe_charged_fee` varchar(150) DEFAULT NULL,
  `detail` varchar(255) DEFAULT NULL,
  `description` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `total_amount` varchar(255) DEFAULT NULL,
  `invoice_amount` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `jobcard_cost_calculators`
--

CREATE TABLE `jobcard_cost_calculators` (
  `id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `date` date DEFAULT NULL,
  `jobname` varchar(200) DEFAULT NULL,
  `board_id` int(11) DEFAULT NULL,
  `pattern_id` int(11) DEFAULT NULL,
  `gram` varchar(100) DEFAULT NULL,
  `width` varchar(100) DEFAULT NULL,
  `cutoff` varchar(100) DEFAULT NULL,
  `quantity` varchar(100) DEFAULT NULL,
  `rate_per_kg` varchar(100) DEFAULT '0',
  `film_per_sqm` varchar(100) DEFAULT '0',
  `total_waste_packing_cost` varchar(100) DEFAULT '0',
  `rate_per_sheet` varchar(100) DEFAULT '0',
  `box_per_sheet` varchar(100) DEFAULT '0',
  `freight` varchar(100) DEFAULT '0',
  `profit` varchar(100) DEFAULT '0',
  `sqm` varchar(100) DEFAULT NULL,
  `pricesqm` varchar(100) DEFAULT NULL,
  `rate_per_sqm` varchar(100) DEFAULT NULL,
  `sumcolor` varchar(100) DEFAULT NULL,
  `no_of_color` varchar(100) DEFAULT NULL,
  `job_card_color` varchar(100) DEFAULT NULL,
  `quote_price` varchar(100) DEFAULT NULL,
  `uv_varnish` varchar(100) DEFAULT NULL,
  `special_uv` varchar(100) DEFAULT NULL,
  `emboss_cost` varchar(100) DEFAULT NULL,
  `die_cost` varchar(100) DEFAULT NULL,
  `pasting_cost` varchar(100) DEFAULT NULL,
  `sheetcost` varchar(100) DEFAULT NULL,
  `cost` varchar(100) DEFAULT NULL,
  `total_cost_of_sheet` varchar(100) DEFAULT NULL,
  `colorname` varchar(100) DEFAULT NULL,
  `machine_name` text DEFAULT NULL,
  `initial_cost` varchar(100) DEFAULT NULL,
  `lemi_exp` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `jobs`
--

CREATE TABLE `jobs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` tinyint(3) UNSIGNED NOT NULL,
  `reserved_at` int(10) UNSIGNED DEFAULT NULL,
  `available_at` int(10) UNSIGNED NOT NULL,
  `created_at` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `job_orders`
--

CREATE TABLE `job_orders` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `ref_order_id` int(11) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `customer_id` int(11) DEFAULT NULL,
  `product_id` int(11) DEFAULT NULL,
  `material_id` int(11) DEFAULT NULL,
  `cad_pdf_id` int(11) DEFAULT NULL,
  `invoice_detail_id` int(11) DEFAULT NULL,
  `pdf_id` int(11) DEFAULT NULL,
  `color_wing_order_id` int(11) DEFAULT NULL,
  `ups_shipment_service_id` int(11) DEFAULT NULL,
  `country` int(11) DEFAULT NULL,
  `order_no` int(11) DEFAULT NULL,
  `name` varchar(255) DEFAULT NULL,
  `status` int(11) DEFAULT NULL,
  `job_date` date DEFAULT NULL,
  `delivery_date` date DEFAULT NULL,
  `plan_id` int(11) DEFAULT NULL,
  `odo_id` int(11) DEFAULT NULL,
  `odo_id_new` int(11) DEFAULT NULL,
  `reprint_order_id` int(11) DEFAULT NULL,
  `dimension` varchar(500) DEFAULT NULL,
  `thickness_mil` varchar(255) DEFAULT NULL,
  `thickness_micro` varchar(255) DEFAULT NULL,
  `hang_hole` varchar(255) DEFAULT NULL,
  `hole` varchar(100) DEFAULT NULL,
  `tear_notch` varchar(255) DEFAULT NULL,
  `zipper` varchar(255) DEFAULT NULL,
  `no_of_label_per_roll` varchar(255) DEFAULT NULL,
  `label_type` int(11) DEFAULT NULL,
  `core_dia` varchar(255) DEFAULT NULL,
  `direction` varchar(255) DEFAULT NULL,
  `color` varchar(60) DEFAULT NULL,
  `shipping_id` int(11) DEFAULT NULL,
  `ship_status` int(11) DEFAULT 0,
  `shipment_status` int(11) DEFAULT 0,
  `change_shipment` int(11) DEFAULT 0,
  `is_approve` tinyint(4) NOT NULL DEFAULT 0,
  `approve_by` int(11) DEFAULT NULL,
  `approve_by_manager` int(11) DEFAULT NULL,
  `approve_comments` text DEFAULT NULL,
  `is_delivered` tinyint(4) NOT NULL DEFAULT 0,
  `without_payment_status` tinyint(4) NOT NULL DEFAULT 0,
  `without_payment_comment` varchar(255) DEFAULT NULL,
  `special_requirement` text DEFAULT NULL,
  `nfc_file` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `file_type` int(11) DEFAULT NULL,
  `all_finishing` text DEFAULT NULL,
  `unit` varchar(20) DEFAULT NULL,
  `print_machine` varchar(50) DEFAULT NULL,
  `previous_order_ref` varchar(100) DEFAULT NULL,
  `inward_links` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `label_price_api_logs`
--

CREATE TABLE `label_price_api_logs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `request_payload` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`request_payload`)),
  `response_payload` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`response_payload`)),
  `response_status` smallint(5) UNSIGNED NOT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `label_types`
--

CREATE TABLE `label_types` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(200) DEFAULT NULL,
  `image` varchar(500) DEFAULT NULL,
  `color_wing_ref_id` int(11) NOT NULL,
  `production_flow_system_id` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `lamitech_boards`
--

CREATE TABLE `lamitech_boards` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(255) DEFAULT NULL,
  `board_type` varchar(255) DEFAULT NULL,
  `category` varchar(255) NOT NULL DEFAULT 'board',
  `exclude_from_gram` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `lamitech_patterns`
--

CREATE TABLE `lamitech_patterns` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(255) DEFAULT NULL,
  `pattern_film_name` varchar(255) DEFAULT NULL,
  `display_name` varchar(255) DEFAULT NULL,
  `weight_in_gram` float DEFAULT NULL,
  `is_active` int(11) DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `lead_reports`
--

CREATE TABLE `lead_reports` (
  `id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `leave_approvals`
--

CREATE TABLE `leave_approvals` (
  `id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `live_chat_notifications`
--

CREATE TABLE `live_chat_notifications` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `chat_id` varchar(255) NOT NULL,
  `assigned_user_id` bigint(20) UNSIGNED NOT NULL,
  `customer_name` varchar(255) DEFAULT NULL,
  `customer_email` varchar(255) DEFAULT NULL,
  `customer_phone` varchar(255) DEFAULT NULL,
  `message_preview` text DEFAULT NULL,
  `reference_id` varchar(255) DEFAULT NULL,
  `chat_url` varchar(255) DEFAULT NULL,
  `status` enum('pending','acknowledged','completed') NOT NULL DEFAULT 'pending',
  `acknowledged_at` timestamp NULL DEFAULT NULL,
  `completed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `locations`
--

CREATE TABLE `locations` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `country` int(11) DEFAULT NULL,
  `type` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `location_wise_finishing_options`
--

CREATE TABLE `location_wise_finishing_options` (
  `id` int(10) UNSIGNED NOT NULL,
  `finishing_id` int(11) DEFAULT NULL,
  `type` int(11) DEFAULT NULL,
  `location_id` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `location_wise_material_options`
--

CREATE TABLE `location_wise_material_options` (
  `id` int(10) UNSIGNED NOT NULL,
  `material_id` int(11) DEFAULT NULL,
  `type` int(11) DEFAULT NULL,
  `location_id` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `login_as_users`
--

CREATE TABLE `login_as_users` (
  `id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `logs`
--

CREATE TABLE `logs` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `value` varchar(500) DEFAULT NULL,
  `type` varchar(200) DEFAULT NULL,
  `status` varchar(200) DEFAULT NULL,
  `ref_id` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `image` text DEFAULT NULL,
  `assign_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `logs_pdfs`
--

CREATE TABLE `logs_pdfs` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `user_type` varchar(255) DEFAULT NULL,
  `actor_name` varchar(191) DEFAULT NULL,
  `actor_email` varchar(191) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(500) DEFAULT NULL,
  `status` varchar(255) DEFAULT NULL,
  `request_category` varchar(50) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `description` text DEFAULT NULL,
  `pdf_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `machines`
--

CREATE TABLE `machines` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(255) DEFAULT NULL,
  `color` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `setup_charges` varchar(255) DEFAULT NULL,
  `printing_charges` varchar(255) DEFAULT NULL,
  `active` int(11) DEFAULT 1,
  `height` int(11) DEFAULT NULL,
  `width` int(11) DEFAULT NULL,
  `biotech_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `material_layers`
--

CREATE TABLE `material_layers` (
  `id` int(11) NOT NULL,
  `material_id` int(11) DEFAULT NULL,
  `layer_1` varchar(50) DEFAULT NULL,
  `layer_2` varchar(50) DEFAULT NULL,
  `layer_3` varchar(50) DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `material_selection_reports`
--

CREATE TABLE `material_selection_reports` (
  `id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `menus`
--

CREATE TABLE `menus` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `menu_items`
--

CREATE TABLE `menu_items` (
  `id` int(10) UNSIGNED NOT NULL,
  `menu_id` int(10) UNSIGNED DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `url` varchar(255) NOT NULL,
  `target` varchar(255) NOT NULL DEFAULT '_self',
  `icon_class` varchar(255) DEFAULT NULL,
  `color` varchar(255) DEFAULT NULL,
  `parent_id` int(11) DEFAULT NULL,
  `order` int(11) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `route` varchar(255) DEFAULT NULL,
  `parameters` text DEFAULT NULL,
  `for_ceo` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `merge_invoices`
--

CREATE TABLE `merge_invoices` (
  `id` int(10) UNSIGNED NOT NULL,
  `invoice_id` varchar(200) DEFAULT NULL,
  `p_id` varchar(200) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `migrations`
--

CREATE TABLE `migrations` (
  `id` int(10) UNSIGNED NOT NULL,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `molds`
--

CREATE TABLE `molds` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `ct_size` int(11) NOT NULL,
  `mm` int(11) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `motivational_quotes`
--

CREATE TABLE `motivational_quotes` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `department` varchar(50) NOT NULL,
  `quote_type` varchar(255) NOT NULL DEFAULT 'morning',
  `quote` text NOT NULL,
  `day` int(2) NOT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `mylar_bag_production_combinations`
--

CREATE TABLE `mylar_bag_production_combinations` (
  `id` int(10) UNSIGNED NOT NULL,
  `finishes` text DEFAULT NULL,
  `extra_finishes` text DEFAULT NULL,
  `micron` text DEFAULT NULL,
  `count` int(11) DEFAULT NULL,
  `temp` text NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `mylar_bag_production_combination_details`
--

CREATE TABLE `mylar_bag_production_combination_details` (
  `id` int(10) UNSIGNED NOT NULL,
  `combination_id` int(11) DEFAULT NULL,
  `order_id` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `icbc_invoice_no` varchar(20) DEFAULT NULL,
  `price` varchar(20) DEFAULT NULL,
  `combine_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `mylar_labour_times`
--

CREATE TABLE `mylar_labour_times` (
  `id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `mylar_share_click_logs`
--

CREATE TABLE `mylar_share_click_logs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `query_id` bigint(20) UNSIGNED NOT NULL,
  `detail_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `share_region` varchar(20) DEFAULT NULL,
  `share_phone` varchar(30) DEFAULT NULL,
  `qty` decimal(14,3) DEFAULT NULL,
  `unit_cost` decimal(14,3) DEFAULT NULL,
  `total_price` decimal(14,3) DEFAULT NULL,
  `share_message` longtext DEFAULT NULL,
  `meta` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`meta`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `mylar_sheet_for_pricings`
--

CREATE TABLE `mylar_sheet_for_pricings` (
  `id` int(10) UNSIGNED NOT NULL,
  `finish_id` int(11) DEFAULT NULL,
  `finishing` varchar(200) NOT NULL,
  `multiplyer` varchar(200) DEFAULT NULL,
  `make_ready_time` varchar(200) DEFAULT NULL,
  `reduction_time` varchar(200) DEFAULT NULL,
  `type` varchar(255) DEFAULT NULL,
  `tag` varchar(255) DEFAULT NULL,
  `machine_id` int(11) DEFAULT NULL,
  `other_data` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `mylor_bags_combinations`
--

CREATE TABLE `mylor_bags_combinations` (
  `id` int(10) UNSIGNED NOT NULL,
  `type` int(11) DEFAULT NULL,
  `zipper_st` int(11) DEFAULT NULL,
  `zipper_cr` int(11) DEFAULT NULL,
  `spot_uv` int(11) DEFAULT NULL,
  `gloss_lamination` int(11) DEFAULT NULL,
  `softtouch_lamination` int(11) DEFAULT NULL,
  `matt_lamination` int(11) DEFAULT NULL,
  `panton_clr` int(11) DEFAULT NULL,
  `foiling` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `d3_spot_uv` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `mylor_plans`
--

CREATE TABLE `mylor_plans` (
  `id` int(10) UNSIGNED NOT NULL,
  `query_id` int(11) DEFAULT NULL,
  `query_detail_id` int(11) DEFAULT NULL,
  `tier` int(11) DEFAULT NULL,
  `width` varchar(200) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `machine` int(11) DEFAULT NULL,
  `size_used` int(11) NOT NULL DEFAULT 0,
  `lenght` varchar(200) DEFAULT NULL,
  `waste` int(11) DEFAULT 0,
  `width_with_gripper` varchar(220) DEFAULT NULL,
  `lenght_with_gripper` varchar(220) DEFAULT NULL,
  `impression_size` varchar(220) DEFAULT NULL,
  `total_ups_on_roll` varchar(200) DEFAULT NULL,
  `compitable` int(11) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `mylor_plan_layouts`
--

CREATE TABLE `mylor_plan_layouts` (
  `id` int(10) UNSIGNED NOT NULL,
  `plan_id` int(11) DEFAULT NULL,
  `job_no` varchar(200) DEFAULT NULL,
  `click` varchar(200) DEFAULT NULL,
  `running_meter` varchar(200) DEFAULT NULL,
  `sqm` varchar(200) DEFAULT NULL,
  `impression` varchar(200) DEFAULT NULL,
  `waste` varchar(200) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `skus` varchar(200) DEFAULT NULL,
  `no_of_ups` int(11) DEFAULT NULL,
  `total_ups_on_click` varchar(200) DEFAULT NULL,
  `total_running_meter` varchar(200) DEFAULT NULL,
  `query_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `mylor_plan_layout_details`
--

CREATE TABLE `mylor_plan_layout_details` (
  `id` int(10) UNSIGNED NOT NULL,
  `sku_id` int(11) DEFAULT NULL,
  `sku_name` varchar(200) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `qty` varchar(200) DEFAULT NULL,
  `mylor_plan_layout_id` int(11) DEFAULT NULL,
  `ComponentName` varchar(200) DEFAULT NULL,
  `query_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `mylor_ranges`
--

CREATE TABLE `mylor_ranges` (
  `id` int(10) UNSIGNED NOT NULL,
  `from` int(11) DEFAULT NULL,
  `to` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `my_active_users`
--

CREATE TABLE `my_active_users` (
  `id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `nfc_cards`
--

CREATE TABLE `nfc_cards` (
  `id` int(10) UNSIGNED NOT NULL,
  `first_name` varchar(200) DEFAULT NULL,
  `last_name` varchar(200) DEFAULT NULL,
  `job_title` varchar(200) DEFAULT NULL,
  `company_name` varchar(200) DEFAULT NULL,
  `email` varchar(200) DEFAULT NULL,
  `phone` varchar(200) DEFAULT NULL,
  `website` varchar(200) DEFAULT NULL,
  `address` varchar(200) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `uid` varchar(200) DEFAULT NULL,
  `insta_link` varchar(200) DEFAULT NULL,
  `google_review_link` varchar(200) DEFAULT NULL,
  `image` varchar(200) DEFAULT NULL,
  `backgound_image` varchar(200) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `notes`
--

CREATE TABLE `notes` (
  `id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(10) UNSIGNED NOT NULL,
  `title` varchar(255) DEFAULT NULL,
  `body` text DEFAULT NULL,
  `image` text DEFAULT NULL,
  `read_users` text DEFAULT NULL,
  `unread_users` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `link` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `oauth_access_tokens`
--

CREATE TABLE `oauth_access_tokens` (
  `id` varchar(100) NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `client_id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) DEFAULT NULL,
  `scopes` text DEFAULT NULL,
  `revoked` tinyint(1) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `expires_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `oauth_auth_codes`
--

CREATE TABLE `oauth_auth_codes` (
  `id` varchar(100) NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `client_id` bigint(20) UNSIGNED NOT NULL,
  `scopes` text DEFAULT NULL,
  `revoked` tinyint(1) NOT NULL,
  `expires_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `oauth_clients`
--

CREATE TABLE `oauth_clients` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `name` varchar(255) NOT NULL,
  `secret` varchar(100) DEFAULT NULL,
  `provider` varchar(255) DEFAULT NULL,
  `redirect` text NOT NULL,
  `personal_access_client` tinyint(1) NOT NULL,
  `password_client` tinyint(1) NOT NULL,
  `revoked` tinyint(1) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `oauth_personal_access_clients`
--

CREATE TABLE `oauth_personal_access_clients` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `client_id` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `oauth_refresh_tokens`
--

CREATE TABLE `oauth_refresh_tokens` (
  `id` varchar(100) NOT NULL,
  `access_token_id` varchar(100) NOT NULL,
  `revoked` tinyint(1) NOT NULL,
  `expires_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `odfl_tokens`
--

CREATE TABLE `odfl_tokens` (
  `id` int(10) UNSIGNED NOT NULL,
  `token` text DEFAULT NULL,
  `token_type` varchar(50) DEFAULT NULL,
  `expiration` varchar(20) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `odoo_modules`
--

CREATE TABLE `odoo_modules` (
  `id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `order_prices`
--

CREATE TABLE `order_prices` (
  `id` int(10) UNSIGNED NOT NULL,
  `order_ref_id` int(11) DEFAULT NULL,
  `rmb` decimal(20,0) DEFAULT NULL,
  `usd` decimal(50,0) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `order_print247`
--

CREATE TABLE `order_print247` (
  `id` int(10) UNSIGNED NOT NULL,
  `type` varchar(200) DEFAULT NULL,
  `subtype` varchar(200) DEFAULT NULL,
  `email` varchar(200) DEFAULT NULL,
  `phone` varchar(200) DEFAULT NULL,
  `artwork` varchar(200) DEFAULT NULL,
  `dimension` varchar(200) DEFAULT NULL,
  `special` varchar(200) DEFAULT NULL,
  `json` longtext DEFAULT NULL,
  `barrier_material` varchar(255) DEFAULT NULL,
  `print_material` varchar(255) DEFAULT NULL,
  `embellishment` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `total_qty` varchar(200) DEFAULT NULL,
  `status` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `order_qr_codes`
--

CREATE TABLE `order_qr_codes` (
  `id` int(10) UNSIGNED NOT NULL,
  `order_id` int(11) DEFAULT NULL,
  `type` varchar(50) DEFAULT NULL,
  `data` longtext DEFAULT NULL,
  `order_ref` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `order_shipment_addresses`
--

CREATE TABLE `order_shipment_addresses` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `order_id` bigint(20) UNSIGNED NOT NULL,
  `shipment_id` bigint(20) UNSIGNED NOT NULL,
  `percentage` decimal(8,2) DEFAULT NULL,
  `qty` decimal(14,4) DEFAULT NULL,
  `price` decimal(14,4) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `order_sku_names`
--

CREATE TABLE `order_sku_names` (
  `id` int(10) UNSIGNED NOT NULL,
  `order_id` int(11) DEFAULT NULL,
  `name` varchar(200) DEFAULT NULL,
  `qty` varchar(200) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `biotech_id` int(11) DEFAULT NULL,
  `id_ref` varchar(200) DEFAULT NULL,
  `ComponentName` varchar(50) DEFAULT NULL,
  `no_of_rolls` int(11) DEFAULT NULL,
  `running_meter` int(11) DEFAULT NULL,
  `web_width` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `order_status_logs`
--

CREATE TABLE `order_status_logs` (
  `id` int(10) UNSIGNED NOT NULL,
  `order_id` int(11) DEFAULT NULL,
  `status` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `order_status_productions`
--

CREATE TABLE `order_status_productions` (
  `id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `packing_lists_cartons`
--

CREATE TABLE `packing_lists_cartons` (
  `id` int(10) UNSIGNED NOT NULL,
  `packing_list_id` int(11) DEFAULT NULL,
  `detail_id` int(11) DEFAULT NULL,
  `carton` int(11) DEFAULT NULL,
  `tracking_id` varchar(255) DEFAULT NULL,
  `logs` text DEFAULT NULL,
  `send` tinyint(1) NOT NULL DEFAULT 0,
  `status` varchar(255) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `weight` varchar(50) DEFAULT NULL,
  `shipper` varchar(20) DEFAULT NULL,
  `activity` text DEFAULT NULL,
  `pickup_date` date DEFAULT NULL,
  `service` varchar(50) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `siblings` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `packing_list_approval`
--

CREATE TABLE `packing_list_approval` (
  `id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pages`
--

CREATE TABLE `pages` (
  `id` int(10) UNSIGNED NOT NULL,
  `author_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `excerpt` text DEFAULT NULL,
  `body` text DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `slug` varchar(255) NOT NULL,
  `meta_description` text DEFAULT NULL,
  `meta_keywords` text DEFAULT NULL,
  `status` enum('ACTIVE','INACTIVE') NOT NULL DEFAULT 'INACTIVE',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `partner_api_keys`
--

CREATE TABLE `partner_api_keys` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `domain` varchar(512) NOT NULL,
  `app_name` varchar(255) NOT NULL,
  `app_key` varchar(255) DEFAULT NULL,
  `api_key` varchar(128) NOT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `password_resets`
--

CREATE TABLE `password_resets` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `payment_chases`
--

CREATE TABLE `payment_chases` (
  `id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `payment_refunds`
--

CREATE TABLE `payment_refunds` (
  `id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `payment_terms`
--

CREATE TABLE `payment_terms` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `due_days` smallint(5) UNSIGNED DEFAULT NULL,
  `payment_type` varchar(32) NOT NULL,
  `percent_required` decimal(8,2) DEFAULT NULL,
  `before_production_percent` decimal(8,2) DEFAULT NULL,
  `before_production_any` tinyint(1) NOT NULL DEFAULT 0,
  `before_shipment_percent` decimal(8,2) DEFAULT NULL,
  `after_ship_credit_days` int(10) UNSIGNED DEFAULT NULL,
  `after_delivered` tinyint(1) NOT NULL DEFAULT 0,
  `deliver_days` int(10) UNSIGNED DEFAULT NULL,
  `status` tinyint(4) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `customer_display_name` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `payment_transactions`
--

CREATE TABLE `payment_transactions` (
  `id` int(10) UNSIGNED NOT NULL,
  `xid` int(11) DEFAULT NULL,
  `transaction_type` varchar(100) DEFAULT NULL,
  `amount` double DEFAULT 0,
  `reference_id` int(11) DEFAULT NULL,
  `reference_type` varchar(100) DEFAULT NULL,
  `date` timestamp NULL DEFAULT NULL,
  `reference_number` varchar(255) DEFAULT NULL,
  `account_id` int(11) DEFAULT NULL,
  `proof` varchar(300) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `refund_type` int(11) DEFAULT NULL,
  `invoice_no` varchar(200) DEFAULT NULL,
  `reason` varchar(200) DEFAULT NULL,
  `status` int(11) NOT NULL DEFAULT 1,
  `payment_gateway` varchar(50) NOT NULL DEFAULT 'manual'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pdfs`
--

CREATE TABLE `pdfs` (
  `id` int(10) UNSIGNED NOT NULL,
  `serial` varchar(50) DEFAULT NULL,
  `file` varchar(555) DEFAULT NULL,
  `sale_rep_approvel` int(11) DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `name` varchar(200) DEFAULT NULL,
  `size` varchar(220) DEFAULT NULL,
  `style` varchar(220) DEFAULT NULL,
  `quantity` varchar(200) DEFAULT NULL,
  `stock` varchar(200) DEFAULT NULL,
  `printing` text DEFAULT NULL,
  `finishing` longtext DEFAULT NULL,
  `shipped` varchar(200) DEFAULT NULL,
  `status` int(11) DEFAULT 0,
  `designer_name` varchar(200) DEFAULT NULL,
  `customer_id` int(11) DEFAULT NULL,
  `design_attribute` longtext DEFAULT NULL,
  `user_id` int(11) NOT NULL,
  `end_date` timestamp NULL DEFAULT NULL,
  `status_designer` int(11) DEFAULT 0,
  `type` int(11) DEFAULT 1,
  `design_type` varchar(200) NOT NULL DEFAULT 'Design',
  `job_status` int(11) DEFAULT 0,
  `no_of_sku` int(11) DEFAULT NULL,
  `invoice_id` int(11) DEFAULT NULL,
  `detail_id` int(11) DEFAULT NULL,
  `order_type` int(11) NOT NULL DEFAULT 1,
  `customer_order_type` varchar(255) DEFAULT NULL,
  `source_file` varchar(555) DEFAULT NULL,
  `server_source_file` text DEFAULT NULL,
  `ap_status` int(11) DEFAULT 0,
  `change_artwork_status` int(11) DEFAULT 0,
  `b_artwork_file` varchar(500) DEFAULT NULL,
  `remarks` varchar(200) DEFAULT NULL,
  `checkboxcheck` int(11) DEFAULT 0,
  `invoice_type` int(11) DEFAULT 0,
  `is_approve` tinyint(1) NOT NULL DEFAULT 0,
  `proof` text DEFAULT NULL,
  `dieline_type` int(11) DEFAULT 0,
  `product` int(11) DEFAULT NULL,
  `product_type` int(11) DEFAULT NULL,
  `sampleCheck` varchar(50) DEFAULT NULL,
  `dxf_file2` varchar(500) DEFAULT NULL,
  `dxf_file1` varchar(500) DEFAULT NULL,
  `img` longtext DEFAULT NULL,
  `area` varchar(200) DEFAULT NULL,
  `dimension` varchar(200) DEFAULT NULL,
  `send_to_dieline` int(11) DEFAULT 0,
  `cad_no` varchar(100) DEFAULT NULL,
  `p_id` int(11) DEFAULT NULL,
  `die_length` float DEFAULT NULL,
  `die_width` float DEFAULT NULL,
  `die_height` float DEFAULT NULL,
  `dxf_file3` varchar(500) DEFAULT NULL,
  `approve_duplicate` tinyint(1) DEFAULT NULL,
  `cad_no_for_design` varchar(255) DEFAULT NULL,
  `is_auto` tinyint(1) NOT NULL DEFAULT 0,
  `area_auto` tinyint(1) NOT NULL DEFAULT 0,
  `material_id` int(11) DEFAULT NULL,
  `label_type` int(11) DEFAULT NULL,
  `direction` varchar(50) DEFAULT NULL,
  `core_dia` int(11) DEFAULT NULL,
  `no_of_label_per_roll` varchar(50) DEFAULT NULL,
  `maximum_roll_dia` varchar(50) DEFAULT NULL,
  `thickness_micron` int(11) DEFAULT NULL,
  `thickness_mill` float DEFAULT NULL,
  `cad_id` int(11) DEFAULT NULL,
  `design_status` int(11) NOT NULL DEFAULT 0,
  `outer_diameter` varchar(255) DEFAULT NULL,
  `core_diameter` varchar(255) DEFAULT NULL,
  `ups_on_roll` int(11) DEFAULT NULL,
  `eye_mark` varchar(255) DEFAULT NULL,
  `roll_direction` varchar(255) DEFAULT NULL,
  `cloud_source_file` text DEFAULT NULL,
  `qc_approve` int(11) DEFAULT NULL,
  `diecuttemplate_dieline_id` varchar(200) DEFAULT NULL,
  `diecuttemplate_dieline_template_id` varchar(200) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `rendering_status` tinyint(1) NOT NULL DEFAULT 0,
  `file_versions` int(11) NOT NULL DEFAULT 0,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `qr_sync` int(11) NOT NULL DEFAULT 0,
  `approved_at` timestamp NULL DEFAULT NULL,
  `artwork` text DEFAULT NULL,
  `reorder_approval` tinyint(1) NOT NULL DEFAULT 0,
  `no_of_strips` int(10) UNSIGNED DEFAULT NULL,
  `strip_width` decimal(12,2) DEFAULT NULL,
  `strip_length` decimal(12,2) DEFAULT NULL,
  `qr_verify` tinyint(1) DEFAULT 0,
  `need_qr` tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `qc_approved_by` int(11) DEFAULT NULL,
  `qc_approved_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pdf_activity_logs`
--

CREATE TABLE `pdf_activity_logs` (
  `id` int(11) NOT NULL,
  `pdf_id` int(11) NOT NULL,
  `latitude` varchar(30) NOT NULL,
  `longitude` varchar(30) NOT NULL,
  `user_ip` varchar(30) NOT NULL,
  `count` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pdf_finishing_options`
--

CREATE TABLE `pdf_finishing_options` (
  `id` int(10) UNSIGNED NOT NULL,
  `pdf_id` int(11) DEFAULT NULL,
  `finishing_option_id` int(11) DEFAULT NULL,
  `value` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pending_address`
--

CREATE TABLE `pending_address` (
  `id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pending_approvals`
--

CREATE TABLE `pending_approvals` (
  `id` int(10) UNSIGNED NOT NULL,
  `module` varchar(255) DEFAULT NULL,
  `module_id` varchar(255) DEFAULT NULL,
  `module_ref_no` text DEFAULT NULL,
  `user_id` int(11) NOT NULL,
  `status_column` varchar(255) DEFAULT NULL,
  `status_value` int(11) DEFAULT NULL,
  `status_name` varchar(255) DEFAULT NULL,
  `is_reprint_approval` tinyint(1) NOT NULL DEFAULT 0,
  `reprint_fault_group` varchar(50) DEFAULT NULL,
  `reprint_faults` text DEFAULT NULL,
  `approver_user_id` int(10) UNSIGNED DEFAULT NULL,
  `approver_comments` text DEFAULT NULL,
  `status` tinyint(4) DEFAULT NULL,
  `comments` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `action_by` int(11) DEFAULT NULL,
  `request_url` varchar(255) DEFAULT NULL,
  `request_method` varchar(255) DEFAULT NULL,
  `request_payload` text DEFAULT NULL,
  `customer_id` int(11) DEFAULT NULL,
  `it_approval` int(11) NOT NULL DEFAULT 0,
  `approval_roles` varchar(255) DEFAULT NULL,
  `zoho_ref_id` varchar(255) DEFAULT NULL,
  `additional_data` varchar(255) DEFAULT NULL,
  `approval_sequence` varchar(255) DEFAULT NULL,
  `current_step` int(11) DEFAULT NULL,
  `approved_by` varchar(255) DEFAULT NULL,
  `read_users` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pending_designs`
--

CREATE TABLE `pending_designs` (
  `id` int(10) UNSIGNED NOT NULL,
  `file` varchar(555) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `name` varchar(200) DEFAULT NULL,
  `status` int(11) DEFAULT 0,
  `designer_name` varchar(200) DEFAULT NULL,
  `customer_id` int(11) DEFAULT NULL,
  `design_attribute` longtext DEFAULT NULL,
  `user_id` int(11) NOT NULL,
  `status_designer` int(11) DEFAULT 0,
  `type` int(11) DEFAULT 1,
  `design_type` varchar(200) NOT NULL DEFAULT 'Design',
  `no_of_sku` int(11) DEFAULT NULL,
  `is_approve` tinyint(1) NOT NULL DEFAULT 0,
  `proof` text DEFAULT NULL,
  `product` int(11) DEFAULT NULL,
  `product_type` int(11) DEFAULT NULL,
  `dimension` varchar(200) DEFAULT NULL,
  `send_to_dieline` int(11) DEFAULT 0,
  `material_id` int(11) DEFAULT NULL,
  `label_type` int(11) DEFAULT NULL,
  `direction` varchar(50) DEFAULT NULL,
  `core_dia` int(11) DEFAULT NULL,
  `no_of_label_per_roll` varchar(50) DEFAULT NULL,
  `maximum_roll_dia` varchar(50) DEFAULT NULL,
  `thickness_micron` int(11) DEFAULT NULL,
  `thickness_mill` float DEFAULT NULL,
  `cad_id` int(11) DEFAULT NULL,
  `finishes` varchar(255) DEFAULT NULL,
  `pdf_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pending_dielines`
--

CREATE TABLE `pending_dielines` (
  `id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pending_for_approval`
--

CREATE TABLE `pending_for_approval` (
  `id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pending_for_clearances`
--

CREATE TABLE `pending_for_clearances` (
  `id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pending_for_dispaches`
--

CREATE TABLE `pending_for_dispaches` (
  `id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pending_invoices`
--

CREATE TABLE `pending_invoices` (
  `id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pending_leads`
--

CREATE TABLE `pending_leads` (
  `id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pending_requests`
--

CREATE TABLE `pending_requests` (
  `id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `request_type` varchar(255) DEFAULT NULL,
  `status` int(11) DEFAULT 0,
  `user_id` int(11) DEFAULT NULL,
  `action_by` int(11) DEFAULT NULL,
  `name` varchar(255) DEFAULT NULL,
  `finishing_attribute` int(11) DEFAULT NULL,
  `file_type_id` int(11) DEFAULT NULL,
  `ref_id` int(11) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `dimension_name` varchar(255) DEFAULT NULL,
  `selected_finishes` text DEFAULT NULL,
  `dimension` int(11) DEFAULT NULL,
  `thickness` varchar(255) DEFAULT NULL,
  `grammage` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pending_us_orders`
--

CREATE TABLE `pending_us_orders` (
  `id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pending_verification_nfcs`
--

CREATE TABLE `pending_verification_nfcs` (
  `id` int(10) UNSIGNED NOT NULL,
  `order_id` int(11) DEFAULT NULL,
  `status` varchar(50) DEFAULT 'Pending',
  `verify_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `permissions`
--

CREATE TABLE `permissions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `key` varchar(255) NOT NULL,
  `table_name` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `permission_role`
--

CREATE TABLE `permission_role` (
  `permission_id` bigint(20) UNSIGNED NOT NULL,
  `role_id` bigint(20) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `per_sku_charges`
--

CREATE TABLE `per_sku_charges` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(200) DEFAULT NULL,
  `rate` varchar(200) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `portal_complete_orders`
--

CREATE TABLE `portal_complete_orders` (
  `id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `posts`
--

CREATE TABLE `posts` (
  `id` int(10) UNSIGNED NOT NULL,
  `author_id` int(11) NOT NULL,
  `category_id` int(11) DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `seo_title` varchar(255) DEFAULT NULL,
  `excerpt` text DEFAULT NULL,
  `body` text NOT NULL,
  `image` varchar(255) DEFAULT NULL,
  `slug` varchar(255) NOT NULL,
  `meta_description` text DEFAULT NULL,
  `meta_keywords` text DEFAULT NULL,
  `status` enum('PUBLISHED','DRAFT','PENDING') NOT NULL DEFAULT 'DRAFT',
  `featured` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `premium_on_usa_prices`
--

CREATE TABLE `premium_on_usa_prices` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(200) DEFAULT NULL,
  `min_percentage` int(11) DEFAULT NULL,
  `max_percentage` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `premium_prices`
--

CREATE TABLE `premium_prices` (
  `id` int(10) UNSIGNED NOT NULL,
  `from` int(11) DEFAULT NULL,
  `to` int(11) DEFAULT NULL,
  `percentage` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `presses`
--

CREATE TABLE `presses` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` float DEFAULT NULL,
  `units` float DEFAULT NULL,
  `coasting_units` float DEFAULT NULL,
  `plate_set_back` float DEFAULT NULL,
  `stock_thickness_minimum` float DEFAULT NULL,
  `stock_thickness_maximum` float DEFAULT NULL,
  `job_area` float DEFAULT NULL,
  `min_sheet_size_width` float DEFAULT NULL,
  `max_sheet_size_width` float DEFAULT NULL,
  `min_sheet_size_height` float DEFAULT NULL,
  `max_sheet_size_height` float DEFAULT NULL,
  `plate_size_width` float DEFAULT NULL,
  `plate_size_height` float DEFAULT NULL,
  `machine_hour_rate` float DEFAULT NULL,
  `machine_ready_time` float DEFAULT NULL,
  `minutes_per_plate` float DEFAULT NULL,
  `wash_up_time_per_spot_color` float DEFAULT NULL,
  `min_cost_per_layout` float DEFAULT NULL,
  `plate_cost` float DEFAULT NULL,
  `sheets_per_hour` float DEFAULT NULL,
  `press_ready_sheet_wastage` float DEFAULT NULL,
  `press_ready_sheet_wastage_per_plate` float DEFAULT NULL,
  `press_running_wastage_percent` float DEFAULT NULL,
  `work_trun_time` float DEFAULT NULL,
  `work_turn_wastage` float DEFAULT NULL,
  `work_tumble_time` float DEFAULT NULL,
  `work_tumble_wastage` float DEFAULT NULL,
  `min_gripper_nargin` float DEFAULT NULL,
  `no_print_margin_upper` float DEFAULT NULL,
  `no_print_margin_lower` float DEFAULT NULL,
  `no_print_margin_right` float DEFAULT NULL,
  `no_print_margin_left` float DEFAULT NULL,
  `ideal_margin_for_mask_upper` float DEFAULT NULL,
  `ideal_margin_for_mask_lower` float DEFAULT NULL,
  `ideal_margin_for_mask_right` float DEFAULT NULL,
  `ideal_margin_for_mask_left` float DEFAULT NULL,
  `min_margin_for_mask_upper` float DEFAULT NULL,
  `min_margin_for_mask_lower` float DEFAULT NULL,
  `min_margin_for_mask_right` float DEFAULT NULL,
  `min_margin_for_mask_left` float DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `press_sizes`
--

CREATE TABLE `press_sizes` (
  `id` int(11) NOT NULL,
  `name` varchar(50) NOT NULL,
  `max_size` varchar(50) NOT NULL,
  `colors_available` varchar(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `from_size` varchar(11) NOT NULL,
  `to_size` varchar(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `printing_click_links`
--

CREATE TABLE `printing_click_links` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `source_job_id` int(10) UNSIGNED NOT NULL,
  `target_job_id` int(10) UNSIGNED NOT NULL,
  `clicks` int(10) UNSIGNED NOT NULL,
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `printing_dies`
--

CREATE TABLE `printing_dies` (
  `id` int(10) UNSIGNED NOT NULL,
  `CuttingLength` varchar(255) DEFAULT NULL,
  `CreasingLength` varchar(255) DEFAULT NULL,
  `PerforationLength` varchar(255) DEFAULT NULL,
  `TotalStationsCount` varchar(255) DEFAULT NULL,
  `serialNo` varchar(255) DEFAULT NULL,
  `status` tinyint(4) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `printing_labour_times`
--

CREATE TABLE `printing_labour_times` (
  `id` int(10) UNSIGNED NOT NULL,
  `finish_id` int(11) DEFAULT NULL,
  `finishing` varchar(200) NOT NULL,
  `multiplyer` varchar(200) DEFAULT NULL,
  `make_ready_time` varchar(200) DEFAULT NULL,
  `reduction_time` varchar(200) DEFAULT NULL,
  `other_data` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `printing_types`
--

CREATE TABLE `printing_types` (
  `id` int(11) NOT NULL,
  `name` varchar(50) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `description` varchar(200) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `processing_orders`
--

CREATE TABLE `processing_orders` (
  `id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `processing_versions`
--

CREATE TABLE `processing_versions` (
  `id` int(10) UNSIGNED NOT NULL,
  `type` varchar(200) DEFAULT NULL,
  `url` varchar(200) DEFAULT NULL,
  `active` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `productions`
--

CREATE TABLE `productions` (
  `id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `production_approvals`
--

CREATE TABLE `production_approvals` (
  `id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `production_flow_synchronization`
--

CREATE TABLE `production_flow_synchronization` (
  `id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `product_machine_wise_prices`
--

CREATE TABLE `product_machine_wise_prices` (
  `id` int(10) UNSIGNED NOT NULL,
  `product_id` int(11) DEFAULT NULL,
  `machine_id` int(11) DEFAULT NULL,
  `startup_delay_time` varchar(200) DEFAULT NULL,
  `speed_reduction_factor` varchar(200) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `projects`
--

CREATE TABLE `projects` (
  `id` int(10) UNSIGNED NOT NULL,
  `serial` varchar(255) NOT NULL,
  `project_name` varchar(255) DEFAULT NULL,
  `stage` varchar(255) DEFAULT NULL,
  `projectdetail` text DEFAULT NULL,
  `pipeline` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `type` varchar(255) DEFAULT NULL,
  `zoho_ref_id` varchar(255) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `customer_id` varchar(255) DEFAULT NULL,
  `amount` float DEFAULT NULL,
  `date` date DEFAULT NULL,
  `po_no` varchar(255) DEFAULT NULL,
  `project_no` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `project_calculations`
--

CREATE TABLE `project_calculations` (
  `id` int(10) UNSIGNED NOT NULL,
  `query_id` int(11) DEFAULT NULL,
  `xml_text` longtext DEFAULT NULL,
  `xml_link` varchar(255) DEFAULT NULL,
  `pdf_link` varchar(255) DEFAULT NULL,
  `pdt_link` varchar(255) DEFAULT NULL,
  `layouts_png` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `tier` int(11) DEFAULT NULL,
  `plan_id` int(11) DEFAULT NULL,
  `xml_name` varchar(255) DEFAULT NULL,
  `machine_id` varchar(255) DEFAULT NULL,
  `plan_method` varchar(200) NOT NULL,
  `status` int(11) NOT NULL DEFAULT 0,
  `xml_file_name` varchar(200) DEFAULT NULL,
  `finish_time` timestamp NULL DEFAULT NULL,
  `out_xml_fail_count` int(11) DEFAULT 0,
  `in_xml_fail_count` int(11) DEFAULT 0,
  `active` int(11) DEFAULT 1,
  `layouts_dxf` text DEFAULT NULL,
  `retry_start_time` timestamp NULL DEFAULT NULL,
  `post` int(11) NOT NULL DEFAULT 0,
  `processing_type` int(11) NOT NULL DEFAULT 0,
  `timezone` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `qc_reverse_logs`
--

CREATE TABLE `qc_reverse_logs` (
  `id` int(10) UNSIGNED NOT NULL,
  `pdf_id` int(11) DEFAULT NULL,
  `faults` varchar(50) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `comments` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `query_account`
--

CREATE TABLE `query_account` (
  `id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `query_attributes`
--

CREATE TABLE `query_attributes` (
  `id` int(10) UNSIGNED NOT NULL,
  `title` varchar(100) DEFAULT NULL,
  `display` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `show_type` varchar(100) DEFAULT NULL,
  `biotech_id` int(11) DEFAULT NULL,
  `folding_piriority` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `query_attribute_options`
--

CREATE TABLE `query_attribute_options` (
  `id` int(10) UNSIGNED NOT NULL,
  `title` varchar(100) DEFAULT NULL,
  `display` varchar(100) DEFAULT NULL,
  `query_attribute_id` int(11) DEFAULT NULL,
  `show_type` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `value` varchar(100) DEFAULT NULL,
  `thickness` varchar(50) DEFAULT NULL,
  `gramage` varchar(50) DEFAULT NULL,
  `biotech_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `query_cads`
--

CREATE TABLE `query_cads` (
  `id` int(10) UNSIGNED NOT NULL,
  `query_id` int(11) DEFAULT NULL,
  `cad_id` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `query_calculation_reports`
--

CREATE TABLE `query_calculation_reports` (
  `id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `query_chats`
--

CREATE TABLE `query_chats` (
  `id` int(10) UNSIGNED NOT NULL,
  `query_id` int(11) DEFAULT NULL,
  `detail_id` int(11) DEFAULT NULL,
  `senderId` int(11) DEFAULT NULL,
  `text` longtext DEFAULT NULL,
  `type` varchar(200) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `query_details`
--

CREATE TABLE `query_details` (
  `id` int(10) UNSIGNED NOT NULL,
  `us_customer_order_id` int(11) DEFAULT NULL,
  `job_name` varchar(255) DEFAULT NULL,
  `job_type` varchar(255) DEFAULT NULL,
  `material_id` int(11) DEFAULT NULL,
  `bench_mark` varchar(255) DEFAULT NULL,
  `benchMark_sample` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `special_requirement` text DEFAULT NULL,
  `dimension` varchar(500) DEFAULT NULL,
  `category_id` int(11) DEFAULT NULL,
  `first` varchar(200) DEFAULT NULL,
  `glass` varchar(200) DEFAULT NULL,
  `bossing` varchar(100) DEFAULT NULL,
  `cut` varchar(100) DEFAULT NULL,
  `pasting` varchar(200) DEFAULT NULL,
  `color` varchar(100) DEFAULT NULL,
  `unit` varchar(50) DEFAULT NULL,
  `sku_name` longtext DEFAULT NULL,
  `sku_qty` longtext DEFAULT NULL,
  `sku_qty1` longtext DEFAULT NULL,
  `sku_qty2` longtext DEFAULT NULL,
  `sku_qty3` longtext DEFAULT NULL,
  `checkbox` int(11) DEFAULT 0,
  `no_of_qty` int(11) DEFAULT NULL,
  `sky_child` varchar(200) DEFAULT NULL,
  `area` varchar(100) DEFAULT NULL,
  `file` longtext DEFAULT NULL,
  `price1` varchar(200) DEFAULT NULL,
  `price2` varchar(200) DEFAULT NULL,
  `price3` varchar(200) DEFAULT NULL,
  `order_urgency` varchar(200) DEFAULT NULL,
  `child_resistant` varchar(200) DEFAULT NULL,
  `tear_notch` varchar(200) DEFAULT NULL,
  `zipper` varchar(200) DEFAULT NULL,
  `hanghole` varchar(200) DEFAULT NULL,
  `hole` varchar(50) DEFAULT NULL,
  `layer` varchar(200) DEFAULT NULL,
  `thickness` varchar(200) DEFAULT NULL,
  `layer_no` int(11) DEFAULT NULL,
  `type` int(11) DEFAULT NULL,
  `unit_cost1` varchar(200) DEFAULT NULL,
  `actual_cost1` varchar(200) DEFAULT NULL,
  `actual_cost2` varchar(200) DEFAULT NULL,
  `actual_cost3` varchar(200) DEFAULT NULL,
  `unit_cost2` varchar(200) DEFAULT NULL,
  `unit_cost3` varchar(200) DEFAULT NULL,
  `main_type` varchar(555) DEFAULT NULL,
  `extra_finishes` varchar(500) DEFAULT NULL,
  `barrier_material` varchar(500) DEFAULT NULL,
  `thickness_micro` varchar(500) DEFAULT NULL,
  `thickness_mil` varchar(500) DEFAULT NULL,
  `sample_img` longtext DEFAULT NULL,
  `direction` varchar(500) DEFAULT NULL,
  `core_dia` varchar(200) DEFAULT NULL,
  `lenght` varchar(200) DEFAULT NULL,
  `width` varchar(200) DEFAULT NULL,
  `height` varchar(200) DEFAULT NULL,
  `shipping` varchar(200) DEFAULT NULL,
  `time` varchar(200) DEFAULT NULL,
  `ups_service` varchar(200) DEFAULT NULL,
  `printing_option_check` longtext DEFAULT NULL,
  `shipping_charges` varchar(200) DEFAULT '0.',
  `process` int(11) DEFAULT 0,
  `no_of_label_per_roll` varchar(200) DEFAULT NULL,
  `label_type` int(11) DEFAULT NULL,
  `order_no` varchar(12) NOT NULL,
  `edit_type` int(11) NOT NULL DEFAULT 1,
  `product_cost` varchar(200) DEFAULT NULL,
  `shipment_cost` varchar(200) DEFAULT NULL,
  `final_cost` varchar(200) DEFAULT NULL,
  `wps` varchar(200) DEFAULT NULL,
  `single_unit_weight` varchar(200) DEFAULT NULL,
  `log_detail` longtext DEFAULT NULL,
  `country_source_id` varchar(200) DEFAULT NULL,
  `sheet_ups` int(11) DEFAULT 6,
  `extra_prices` text DEFAULT NULL,
  `pr_total` text DEFAULT NULL,
  `xml_request` tinyint(4) NOT NULL DEFAULT 0,
  `dxf_file_path` varchar(255) DEFAULT NULL,
  `dfx_firebase_file` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `query_detail_attachments`
--

CREATE TABLE `query_detail_attachments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `query_detail_id` bigint(20) UNSIGNED DEFAULT NULL,
  `draft_token` varchar(64) DEFAULT NULL,
  `url` text NOT NULL,
  `name` varchar(255) DEFAULT NULL,
  `file_type` varchar(20) NOT NULL DEFAULT 'file',
  `mime` varchar(255) DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `query_detail_finishings`
--

CREATE TABLE `query_detail_finishings` (
  `id` int(10) UNSIGNED NOT NULL,
  `query_detail_id` int(11) DEFAULT NULL,
  `finishing_id` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `value` varchar(255) DEFAULT NULL,
  `status` int(11) NOT NULL DEFAULT 1,
  `forcefully` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `query_directions`
--

CREATE TABLE `query_directions` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(200) DEFAULT NULL,
  `img` varchar(500) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `value` varchar(200) DEFAULT NULL,
  `value2` varchar(200) DEFAULT NULL,
  `color_wing_ref_id` int(11) NOT NULL,
  `tag` varchar(50) DEFAULT NULL,
  `name2` varchar(255) DEFAULT NULL,
  `film_roll` tinyint(4) NOT NULL DEFAULT 0,
  `production_flow_system_id` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `query_finishes_data`
--

CREATE TABLE `query_finishes_data` (
  `id` int(10) UNSIGNED NOT NULL,
  `finishing_name` varchar(200) DEFAULT NULL,
  `value` varchar(200) DEFAULT NULL,
  `main_heading` varchar(200) DEFAULT NULL,
  `save_attribute_name` varchar(200) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `order_type` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `query_plans`
--

CREATE TABLE `query_plans` (
  `id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `query_prices`
--

CREATE TABLE `query_prices` (
  `id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `query_reports`
--

CREATE TABLE `query_reports` (
  `id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `query_report_alls`
--

CREATE TABLE `query_report_alls` (
  `id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `query_shipments`
--

CREATE TABLE `query_shipments` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `query_shipment_costs`
--

CREATE TABLE `query_shipment_costs` (
  `id` int(10) UNSIGNED NOT NULL,
  `query_shipment_id` int(11) DEFAULT NULL,
  `from` float DEFAULT NULL,
  `to` float DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `unit_type` varchar(255) DEFAULT NULL,
  `pak_total` float DEFAULT NULL,
  `china_total` float DEFAULT NULL,
  `usa_total` float DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `query_tags`
--

CREATE TABLE `query_tags` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(200) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `attachment_req` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `quote_change_requests`
--

CREATE TABLE `quote_change_requests` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `query_id` bigint(20) UNSIGNED NOT NULL,
  `source_type` varchar(32) NOT NULL DEFAULT 'quote',
  `source_id` bigint(20) UNSIGNED DEFAULT NULL,
  `submitted_by` bigint(20) UNSIGNED DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `request_payload` longtext DEFAULT NULL,
  `snapshot_before` longtext DEFAULT NULL,
  `approved_by` bigint(20) UNSIGNED DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `reject_reason` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `quote_reports`
--

CREATE TABLE `quote_reports` (
  `id` int(10) UNSIGNED NOT NULL,
  `query_id` int(11) DEFAULT NULL,
  `status` tinyint(4) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `reverse_status` tinyint(4) DEFAULT NULL,
  `is_commercial` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `quote_tags`
--

CREATE TABLE `quote_tags` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(200) DEFAULT NULL,
  `color` varchar(50) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `class` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `quote_versions`
--

CREATE TABLE `quote_versions` (
  `id` int(10) UNSIGNED NOT NULL,
  `customer_id` int(11) DEFAULT NULL,
  `us_customer_order_id` int(11) DEFAULT NULL,
  `query_detail_id` int(11) NOT NULL,
  `sale_rep_id` int(11) DEFAULT NULL,
  `image` varchar(200) DEFAULT NULL,
  `dimensions_1dp` varchar(255) DEFAULT NULL,
  `area` varchar(100) DEFAULT NULL,
  `job_name` varchar(255) DEFAULT NULL,
  `board_id` int(11) DEFAULT NULL,
  `barrier_material` varchar(50) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `special_requirement` text DEFAULT NULL,
  `dimension` varchar(500) DEFAULT NULL,
  `first` varchar(200) DEFAULT NULL,
  `glass` varchar(200) DEFAULT NULL,
  `bossing` varchar(100) DEFAULT NULL,
  `cut` varchar(100) DEFAULT NULL,
  `pasting` varchar(200) DEFAULT NULL,
  `color` varchar(100) DEFAULT NULL,
  `sku_name` longtext DEFAULT NULL,
  `sku_qty` longtext DEFAULT NULL,
  `sku_qty1` longtext DEFAULT NULL,
  `sku_qty2` longtext DEFAULT NULL,
  `sku_qty3` longtext DEFAULT NULL,
  `no_of_qty` int(11) DEFAULT NULL,
  `file` longtext DEFAULT NULL,
  `price1` varchar(200) DEFAULT NULL,
  `price2` varchar(200) DEFAULT NULL,
  `price3` varchar(200) DEFAULT NULL,
  `tear_notch` varchar(200) DEFAULT NULL,
  `zipper` varchar(200) DEFAULT NULL,
  `hanghole` varchar(200) DEFAULT NULL,
  `hole` varchar(50) DEFAULT NULL,
  `type` int(11) DEFAULT NULL,
  `unit_cost1` varchar(200) DEFAULT NULL,
  `actual_cost1` varchar(200) DEFAULT NULL,
  `actual_cost2` varchar(200) DEFAULT NULL,
  `actual_cost3` varchar(200) DEFAULT NULL,
  `unit_cost2` varchar(200) DEFAULT NULL,
  `unit_cost3` varchar(200) DEFAULT NULL,
  `extra_finishes` text DEFAULT NULL,
  `thickness_micro` varchar(500) DEFAULT NULL,
  `thickness_mil` varchar(500) DEFAULT NULL,
  `direction` varchar(500) DEFAULT NULL,
  `core_dia` varchar(200) DEFAULT NULL,
  `lenght` varchar(200) DEFAULT NULL,
  `width` varchar(200) DEFAULT NULL,
  `height` varchar(200) DEFAULT NULL,
  `time` varchar(200) DEFAULT NULL,
  `ups_service` varchar(200) DEFAULT NULL,
  `shipping_charges` varchar(200) DEFAULT '0.',
  `no_of_label_per_roll` varchar(200) DEFAULT NULL,
  `label_type` int(11) DEFAULT NULL,
  `product_cost` varchar(200) DEFAULT NULL,
  `shipment_cost_unit` varchar(200) DEFAULT NULL,
  `final_cost` varchar(200) DEFAULT NULL,
  `wps` varchar(200) DEFAULT NULL,
  `single_unit_weight` varchar(200) DEFAULT NULL,
  `country_source_id` varchar(200) DEFAULT NULL,
  `sheet_ups` int(11) DEFAULT 6,
  `extra_prices` text DEFAULT NULL,
  `pr_total` text DEFAULT NULL,
  `dxf_file_path` longtext DEFAULT NULL,
  `dxf_file_path_2` longtext DEFAULT NULL,
  `dfx_firebase_file` longtext DEFAULT NULL,
  `query_project_name` varchar(255) DEFAULT NULL,
  `shipment_cost_per_kg` text DEFAULT NULL,
  `total_shipment_cost` text DEFAULT NULL,
  `product_cost_per_kg` text DEFAULT NULL,
  `total_product_cost` text DEFAULT NULL,
  `total_unit_price` text DEFAULT NULL,
  `premium_percentage` text DEFAULT NULL,
  `premium_amount` text DEFAULT NULL,
  `machineused` text DEFAULT NULL,
  `old_suggested` varchar(255) DEFAULT NULL,
  `old_final_cost` varchar(255) DEFAULT NULL,
  `old_total` varchar(255) DEFAULT NULL,
  `plans` varchar(255) DEFAULT NULL,
  `die_length` decimal(20,0) DEFAULT NULL,
  `die_width` decimal(20,0) DEFAULT NULL,
  `dfx_firebase_file_2` longtext DEFAULT NULL,
  `processing` text DEFAULT NULL,
  `rec_die` longtext DEFAULT NULL,
  `sample_create` varchar(200) DEFAULT NULL,
  `cad_no` varchar(200) DEFAULT NULL,
  `pdf_id` int(11) DEFAULT NULL,
  `old_suggested_price` longtext DEFAULT NULL,
  `old_detail_id` int(11) DEFAULT NULL,
  `estimate_tier` int(11) DEFAULT NULL,
  `previous_finishes` text DEFAULT NULL,
  `previous_length_width_height` varchar(255) DEFAULT NULL,
  `weight_calculate_other` varchar(255) DEFAULT NULL,
  `dxf_file_path_3` longtext DEFAULT NULL,
  `dfx_firebase_file_3` longtext DEFAULT NULL,
  `dxf_file_path_4` longtext DEFAULT NULL,
  `dfx_firebase_file_4` longtext DEFAULT NULL,
  `startup_charges` varchar(100) NOT NULL DEFAULT '0',
  `referral_unitprice` text DEFAULT NULL,
  `referral_totalprice` text DEFAULT NULL,
  `maximum_roll_dia` varchar(20) DEFAULT NULL,
  `old_micron` int(11) DEFAULT NULL,
  `old_area` float DEFAULT NULL,
  `production_country` int(11) DEFAULT NULL,
  `final_unit_price1` varchar(20) DEFAULT NULL,
  `final_unit_price2` varchar(20) DEFAULT NULL,
  `final_unit_price3` varchar(20) DEFAULT NULL,
  `final_price1` varchar(20) DEFAULT NULL,
  `final_price2` varchar(20) DEFAULT NULL,
  `final_price3` varchar(20) DEFAULT NULL,
  `referral_percentage` varchar(20) DEFAULT NULL,
  `print_machine` varchar(100) DEFAULT NULL,
  `area_required` tinyint(1) NOT NULL DEFAULT 0,
  `area_auto` tinyint(1) NOT NULL DEFAULT 0,
  `dim_after_process` varchar(50) DEFAULT NULL,
  `process_auto` tinyint(1) NOT NULL DEFAULT 0,
  `design_id` int(11) DEFAULT NULL,
  `previous_order_ref` varchar(50) DEFAULT NULL,
  `credit_unitprice` varchar(50) DEFAULT NULL,
  `credit_totalprice` varchar(50) DEFAULT NULL,
  `selected_tier` varchar(255) DEFAULT NULL,
  `discount_on_ecomm` varchar(200) DEFAULT NULL,
  `reprint_order_id` int(11) DEFAULT NULL,
  `quote_by` int(11) DEFAULT NULL,
  `discuss_with_ceo` tinyint(1) NOT NULL DEFAULT 0,
  `approved` tinyint(1) NOT NULL DEFAULT 0,
  `blister_count` int(11) DEFAULT NULL,
  `mold_count` int(11) DEFAULT NULL,
  `ai_price_suggestions` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `rate_logs`
--

CREATE TABLE `rate_logs` (
  `id` int(10) UNSIGNED NOT NULL,
  `type` int(11) DEFAULT NULL,
  `img` int(11) DEFAULT NULL,
  `area` varchar(200) DEFAULT NULL,
  `quantity` int(200) DEFAULT NULL,
  `rate` varchar(200) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `sku_type` varchar(200) DEFAULT NULL,
  `dimension` varchar(200) DEFAULT NULL,
  `customer_id` int(200) NOT NULL,
  `query_id` int(11) DEFAULT NULL,
  `detail` int(11) DEFAULT NULL,
  `wps` decimal(10,3) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `rate_reports`
--

CREATE TABLE `rate_reports` (
  `id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `realtime_pricings`
--

CREATE TABLE `realtime_pricings` (
  `id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `real_time_uppings`
--

CREATE TABLE `real_time_uppings` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `product_id` bigint(20) UNSIGNED DEFAULT NULL,
  `pdf_id` bigint(20) UNSIGNED DEFAULT NULL,
  `cad_no` varchar(255) DEFAULT NULL,
  `dimension` varchar(255) DEFAULT NULL,
  `dxf_file` text NOT NULL,
  `dxf_source` varchar(20) NOT NULL DEFAULT 'upload',
  `quantity` int(10) UNSIGNED NOT NULL,
  `no_of_ups` int(10) UNSIGNED NOT NULL,
  `api_success` tinyint(1) NOT NULL DEFAULT 0,
  `http_code` smallint(5) UNSIGNED DEFAULT NULL,
  `api_product_id` varchar(255) DEFAULT NULL,
  `api_response` longtext DEFAULT NULL,
  `image_paths` longtext DEFAULT NULL,
  `image_urls` longtext DEFAULT NULL,
  `xml_content` longtext DEFAULT NULL,
  `xml_output_content` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `real_time_upping_caches`
--

CREATE TABLE `real_time_upping_caches` (
  `id` int(10) UNSIGNED NOT NULL,
  `payload_hash` varchar(64) NOT NULL,
  `upping_source` varchar(16) DEFAULT NULL,
  `product_id` int(10) UNSIGNED DEFAULT NULL,
  `payload` longtext NOT NULL,
  `response` longtext NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `referrals`
--

CREATE TABLE `referrals` (
  `id` int(10) UNSIGNED NOT NULL,
  `sale_rep_id` int(11) DEFAULT NULL,
  `name` varchar(255) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `phone` int(11) DEFAULT NULL,
  `country` varchar(50) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `commision` int(11) DEFAULT NULL,
  `bank_name` varchar(100) DEFAULT NULL,
  `account_name` varchar(200) DEFAULT NULL,
  `account_number` int(20) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `referral_code` int(4) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `referral_banks`
--

CREATE TABLE `referral_banks` (
  `id` int(10) UNSIGNED NOT NULL,
  `referral_id` int(11) DEFAULT NULL,
  `bank_name` varchar(100) DEFAULT NULL,
  `account_name` varchar(100) DEFAULT NULL,
  `account_no` varchar(50) DEFAULT NULL,
  `iban` varchar(50) DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `referral_commission_logs`
--

CREATE TABLE `referral_commission_logs` (
  `id` int(10) UNSIGNED NOT NULL,
  `referral_id` int(11) DEFAULT NULL,
  `payment_id` int(11) DEFAULT NULL,
  `commission` float DEFAULT NULL,
  `amount` float DEFAULT NULL,
  `type` varchar(10) NOT NULL DEFAULT 'in',
  `date` timestamp NULL DEFAULT NULL,
  `proof` text DEFAULT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `referral_payout_requests`
--

CREATE TABLE `referral_payout_requests` (
  `id` int(10) UNSIGNED NOT NULL,
  `referral_id` int(11) DEFAULT NULL,
  `amount` int(11) DEFAULT NULL,
  `pay_to_bank_id` int(11) DEFAULT NULL,
  `status` tinyint(1) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `referral_transactions`
--

CREATE TABLE `referral_transactions` (
  `id` int(10) UNSIGNED NOT NULL,
  `referral_id` int(11) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `amount` int(11) DEFAULT NULL,
  `transaction_type` enum('payout','adjustment_in','adjustment_out') NOT NULL DEFAULT 'payout',
  `proof` text DEFAULT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `refund_types`
--

CREATE TABLE `refund_types` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(200) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `regular_offset_pricings`
--

CREATE TABLE `regular_offset_pricings` (
  `id` int(11) NOT NULL,
  `press_size_id` int(11) NOT NULL,
  `min_sheets` int(11) NOT NULL,
  `max_sheets` int(11) NOT NULL,
  `color_1` decimal(10,2) DEFAULT NULL,
  `color_4` decimal(10,2) DEFAULT NULL,
  `color_5` decimal(10,2) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `price_per_color` float DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `report_mylors`
--

CREATE TABLE `report_mylors` (
  `id` int(10) UNSIGNED NOT NULL,
  `job_name` varchar(255) DEFAULT NULL,
  `order_id` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `width` varchar(50) NOT NULL DEFAULT '0',
  `height` varchar(50) NOT NULL DEFAULT '0',
  `gusset` varchar(50) NOT NULL DEFAULT '0',
  `lenghtfinal` varchar(50) NOT NULL DEFAULT '0',
  `widthfinal` varchar(50) NOT NULL DEFAULT '0',
  `running_meter` varchar(50) DEFAULT NULL,
  `pref_width` varchar(50) DEFAULT NULL,
  `qty` varchar(200) DEFAULT NULL,
  `waste` varchar(200) DEFAULT NULL,
  `sqm` varchar(200) DEFAULT NULL,
  `sqm_waste` varchar(200) DEFAULT NULL,
  `no_of_ups` int(11) DEFAULT NULL,
  `job_date` varchar(200) DEFAULT NULL,
  `web_width` varchar(200) DEFAULT NULL,
  `plan` varchar(200) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `reprint_order_reports`
--

CREATE TABLE `reprint_order_reports` (
  `id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `request_change_shipments`
--

CREATE TABLE `request_change_shipments` (
  `id` int(10) UNSIGNED NOT NULL,
  `invoice_id` int(11) DEFAULT NULL,
  `json` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `status` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `rfq_reports`
--

CREATE TABLE `rfq_reports` (
  `id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `roles`
--

CREATE TABLE `roles` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `display_name` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `sale_rep_quotes`
--

CREATE TABLE `sale_rep_quotes` (
  `id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `sample_requests`
--

CREATE TABLE `sample_requests` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `customer_id` bigint(20) UNSIGNED NOT NULL,
  `cad_id` bigint(20) UNSIGNED DEFAULT NULL,
  `cad_no` varchar(255) DEFAULT NULL,
  `with_printing` tinyint(4) NOT NULL DEFAULT 0,
  `attachment` text DEFAULT NULL,
  `comments` text DEFAULT NULL,
  `status` tinyint(4) NOT NULL DEFAULT 0,
  `sale_rep_id` bigint(20) UNSIGNED DEFAULT NULL,
  `completed_by` bigint(20) UNSIGNED DEFAULT NULL,
  `completed_at` timestamp NULL DEFAULT NULL,
  `deletion_reason` text DEFAULT NULL,
  `deleted_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `designer_id` bigint(20) UNSIGNED DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `sessions`
--

CREATE TABLE `sessions` (
  `id` varchar(255) NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `latitude` varchar(50) DEFAULT NULL,
  `longitude` varchar(50) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `last_activity` bigint(20) NOT NULL,
  `active` tinyint(4) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `settings`
--

CREATE TABLE `settings` (
  `id` int(10) UNSIGNED NOT NULL,
  `key` varchar(255) NOT NULL,
  `display_name` varchar(255) NOT NULL,
  `value` text DEFAULT NULL,
  `details` text DEFAULT NULL,
  `type` varchar(255) NOT NULL,
  `order` int(11) NOT NULL DEFAULT 1,
  `group` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `shipment_tags`
--

CREATE TABLE `shipment_tags` (
  `id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `shipment_ups_costs`
--

CREATE TABLE `shipment_ups_costs` (
  `id` int(11) NOT NULL,
  `to` varchar(200) DEFAULT NULL,
  `from` varchar(200) DEFAULT NULL,
  `china_rate` varchar(200) NOT NULL,
  `pak_rate` varchar(200) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `shipping_labels`
--

CREATE TABLE `shipping_labels` (
  `id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `company_name` varchar(200) DEFAULT NULL,
  `product_name` varchar(200) DEFAULT NULL,
  `sku_number` varchar(100) DEFAULT NULL,
  `total_quantity` varchar(100) DEFAULT NULL,
  `total_box` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `sku_names`
--

CREATE TABLE `sku_names` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(255) DEFAULT NULL,
  `tier1` int(11) DEFAULT NULL,
  `tier2` int(11) DEFAULT NULL,
  `tier3` int(11) DEFAULT NULL,
  `query_detail_id` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `ComponentName` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `sku_packing_list_details`
--

CREATE TABLE `sku_packing_list_details` (
  `id` int(11) NOT NULL,
  `detail_id` int(11) DEFAULT NULL,
  `sku_id` int(11) DEFAULT NULL,
  `qty` varchar(200) NOT NULL DEFAULT '0',
  `created_at` timestamp(6) NOT NULL DEFAULT current_timestamp(6),
  `updated_at` timestamp(6) NULL DEFAULT NULL,
  `no_of_ctn` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `sliting_labour_times`
--

CREATE TABLE `sliting_labour_times` (
  `id` int(10) UNSIGNED NOT NULL,
  `finishing` varchar(200) DEFAULT NULL,
  `multiplyer` varchar(200) DEFAULT NULL,
  `make_ready_time` varchar(200) DEFAULT NULL,
  `reduction_time` varchar(200) DEFAULT NULL,
  `other_data` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `spell_checkers`
--

CREATE TABLE `spell_checkers` (
  `id` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `states`
--

CREATE TABLE `states` (
  `id` int(11) NOT NULL,
  `name` varchar(50) DEFAULT NULL,
  `code` char(20) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `statuses`
--

CREATE TABLE `statuses` (
  `id` int(10) UNSIGNED NOT NULL,
  `status` varchar(200) DEFAULT NULL,
  `title` varchar(200) DEFAULT NULL,
  `slug` varchar(200) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `subscriptions`
--

CREATE TABLE `subscriptions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `stripe_id` varchar(255) NOT NULL,
  `stripe_status` varchar(255) NOT NULL,
  `stripe_plan` varchar(255) DEFAULT NULL,
  `quantity` int(11) DEFAULT NULL,
  `trial_ends_at` timestamp NULL DEFAULT NULL,
  `ends_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `subscription_items`
--

CREATE TABLE `subscription_items` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `subscription_id` bigint(20) UNSIGNED NOT NULL,
  `stripe_id` varchar(255) NOT NULL,
  `stripe_plan` varchar(255) NOT NULL,
  `quantity` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `support_tickets`
--

CREATE TABLE `support_tickets` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `ticket_no` bigint(20) UNSIGNED NOT NULL,
  `subject` varchar(255) NOT NULL,
  `description` text NOT NULL,
  `status` varchar(32) NOT NULL DEFAULT 'OPEN',
  `priority` varchar(16) NOT NULL DEFAULT 'MEDIUM',
  `module` varchar(32) DEFAULT NULL,
  `creator_id` bigint(20) UNSIGNED NOT NULL,
  `closed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `support_ticket_activity_logs`
--

CREATE TABLE `support_ticket_activity_logs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `ticket_id` bigint(20) UNSIGNED NOT NULL,
  `actor_id` bigint(20) UNSIGNED NOT NULL,
  `action` varchar(32) NOT NULL,
  `metadata` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`metadata`)),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `support_ticket_assignments`
--

CREATE TABLE `support_ticket_assignments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `ticket_id` bigint(20) UNSIGNED NOT NULL,
  `assignee_id` bigint(20) UNSIGNED NOT NULL,
  `assigner_id` bigint(20) UNSIGNED NOT NULL,
  `round` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `status` varchar(16) NOT NULL DEFAULT 'PENDING',
  `note` text DEFAULT NULL,
  `can_close` tinyint(1) NOT NULL DEFAULT 0,
  `decision_note` text DEFAULT NULL,
  `decided_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `support_ticket_attachments`
--

CREATE TABLE `support_ticket_attachments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `ticket_id` bigint(20) UNSIGNED NOT NULL,
  `comment_id` bigint(20) UNSIGNED DEFAULT NULL,
  `file_name` varchar(255) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `mime_type` varchar(128) NOT NULL,
  `size_bytes` bigint(20) UNSIGNED NOT NULL DEFAULT 0,
  `uploaded_by_id` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `support_ticket_comments`
--

CREATE TABLE `support_ticket_comments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `ticket_id` bigint(20) UNSIGNED NOT NULL,
  `author_id` bigint(20) UNSIGNED NOT NULL,
  `body` text NOT NULL,
  `is_edited` tinyint(1) NOT NULL DEFAULT 0,
  `is_deleted` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `tags`
--

CREATE TABLE `tags` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `test`
--

CREATE TABLE `test` (
  `id` int(10) UNSIGNED NOT NULL,
  `i` int(11) DEFAULT NULL,
  `name` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `teststripes`
--

CREATE TABLE `teststripes` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `customer_id` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `state` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `test_tables`
--

CREATE TABLE `test_tables` (
  `id` int(10) UNSIGNED NOT NULL,
  `msg_body` varchar(255) DEFAULT NULL,
  `instance` varchar(255) DEFAULT NULL,
  `portal_number` varchar(255) DEFAULT NULL,
  `customer_number` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `translations`
--

CREATE TABLE `translations` (
  `id` int(10) UNSIGNED NOT NULL,
  `table_name` varchar(255) NOT NULL,
  `column_name` varchar(255) NOT NULL,
  `foreign_key` int(10) UNSIGNED NOT NULL,
  `locale` varchar(255) NOT NULL,
  `value` text NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `turnaround_times`
--

CREATE TABLE `turnaround_times` (
  `id` int(10) UNSIGNED NOT NULL,
  `shipment_service_id` int(11) DEFAULT NULL,
  `type` varchar(200) DEFAULT NULL,
  `text` varchar(200) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `twilio_backup_tables`
--

CREATE TABLE `twilio_backup_tables` (
  `id` int(10) UNSIGNED NOT NULL,
  `key` varchar(255) DEFAULT NULL,
  `year` int(11) DEFAULT NULL,
  `start_id` int(11) DEFAULT NULL,
  `end_id` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `twilio_call2023`
--

CREATE TABLE `twilio_call2023` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `portal_number` varchar(255) DEFAULT NULL,
  `customer_number` varchar(255) DEFAULT NULL,
  `date` date NOT NULL,
  `data` longtext NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `contact_id` int(11) DEFAULT NULL,
  `conversation_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `twilio_call2024`
--

CREATE TABLE `twilio_call2024` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `portal_number` varchar(255) DEFAULT NULL,
  `customer_number` varchar(255) DEFAULT NULL,
  `date` date NOT NULL,
  `data` longtext NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `contact_id` int(11) DEFAULT NULL,
  `conversation_id` int(11) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `twilio_calls`
--

CREATE TABLE `twilio_calls` (
  `id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `data` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `twilio_call_logs`
--

CREATE TABLE `twilio_call_logs` (
  `id` int(10) UNSIGNED NOT NULL,
  `call_id` varchar(255) DEFAULT NULL,
  `direction` varchar(255) DEFAULT NULL,
  `start_time` varchar(255) DEFAULT NULL,
  `end_time` varchar(255) DEFAULT NULL,
  `duration` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `portal_number` varchar(255) DEFAULT NULL,
  `customer_number` varchar(255) DEFAULT NULL,
  `status` varchar(255) DEFAULT NULL,
  `date` date DEFAULT NULL,
  `time` int(11) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `contact_id` int(11) DEFAULT NULL,
  `role` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `is_forward` tinyint(4) DEFAULT 0,
  `recording` text DEFAULT NULL,
  `conversation_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `twilio_call_reviews`
--

CREATE TABLE `twilio_call_reviews` (
  `id` int(10) UNSIGNED NOT NULL,
  `status` enum('excellent','good','average','bad') DEFAULT NULL,
  `call_id` int(11) DEFAULT NULL,
  `comments` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `twilio_chat2023`
--

CREATE TABLE `twilio_chat2023` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `conversation_id` int(11) NOT NULL,
  `date` date NOT NULL,
  `data` longtext NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `twilio_chat2024`
--

CREATE TABLE `twilio_chat2024` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `conversation_id` int(11) NOT NULL,
  `date` date NOT NULL,
  `data` longtext NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `twilio_contacts`
--

CREATE TABLE `twilio_contacts` (
  `id` int(10) UNSIGNED NOT NULL,
  `customer_id` int(11) DEFAULT NULL,
  `name` varchar(255) DEFAULT NULL,
  `number` varchar(255) DEFAULT NULL,
  `photo` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `others` varchar(255) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `is_whatsapp` tinyint(4) NOT NULL DEFAULT 0,
  `company` varchar(255) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `address` longtext DEFAULT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `twilio_conversations`
--

CREATE TABLE `twilio_conversations` (
  `id` int(10) UNSIGNED NOT NULL,
  `contact_id` int(11) DEFAULT NULL,
  `portal_number` varchar(255) DEFAULT NULL,
  `customer_number` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `last_message` text DEFAULT NULL,
  `count` int(11) DEFAULT 0,
  `last_direction` varchar(255) DEFAULT NULL,
  `last_time` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `twilio_cron_jobs`
--

CREATE TABLE `twilio_cron_jobs` (
  `id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `key` varchar(255) DEFAULT NULL,
  `year` int(11) NOT NULL,
  `month` int(11) NOT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `twilio_messages_logs`
--

CREATE TABLE `twilio_messages_logs` (
  `id` int(10) UNSIGNED NOT NULL,
  `conversation_id` int(11) DEFAULT NULL,
  `date` date DEFAULT NULL,
  `direction` varchar(255) DEFAULT NULL,
  `body` text DEFAULT NULL,
  `dateSent` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `response_time` int(11) NOT NULL DEFAULT 0,
  `media` text DEFAULT NULL,
  `type` varchar(20) DEFAULT NULL,
  `sid` varchar(255) DEFAULT NULL,
  `media1` text DEFAULT NULL,
  `media_type` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `twilio_twimil_apps`
--

CREATE TABLE `twilio_twimil_apps` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `number` varchar(255) DEFAULT NULL,
  `app_id` varchar(255) DEFAULT NULL,
  `name` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `time` int(11) DEFAULT NULL,
  `status` tinyint(4) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `twilio_whatsapp2023`
--

CREATE TABLE `twilio_whatsapp2023` (
  `id` int(10) UNSIGNED NOT NULL,
  `conversation_id` int(11) NOT NULL,
  `date` date NOT NULL,
  `data` longtext NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `twilio_whatsapp2024`
--

CREATE TABLE `twilio_whatsapp2024` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `conversation_id` int(11) NOT NULL,
  `date` date NOT NULL,
  `data` longtext NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `twilio_whatsapp_conversations`
--

CREATE TABLE `twilio_whatsapp_conversations` (
  `id` int(10) UNSIGNED NOT NULL,
  `contact_id` int(11) DEFAULT NULL,
  `portal_number` varchar(255) DEFAULT NULL,
  `customer_number` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `last_message` text DEFAULT NULL,
  `last_direction` varchar(255) DEFAULT NULL,
  `last_time` int(11) DEFAULT NULL,
  `count` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `twilio_whatsapp_messages_logs`
--

CREATE TABLE `twilio_whatsapp_messages_logs` (
  `id` int(10) UNSIGNED NOT NULL,
  `conversation_id` int(11) DEFAULT NULL,
  `date` date DEFAULT NULL,
  `direction` varchar(255) DEFAULT NULL,
  `body` text DEFAULT NULL,
  `dateSent` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `type` varchar(200) DEFAULT 'text',
  `response_time` int(11) DEFAULT NULL,
  `sid` varchar(255) DEFAULT NULL,
  `status` varchar(255) DEFAULT NULL,
  `media_type` varchar(255) DEFAULT NULL,
  `file` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ups_fuel_subcharges`
--

CREATE TABLE `ups_fuel_subcharges` (
  `id` int(10) UNSIGNED NOT NULL,
  `from` date DEFAULT NULL,
  `to` date DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `rate` varchar(200) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ups_shipment_costs`
--

CREATE TABLE `ups_shipment_costs` (
  `id` int(11) NOT NULL,
  `from` varchar(200) DEFAULT NULL,
  `to` varchar(200) DEFAULT NULL,
  `pak_rate` varchar(200) NOT NULL,
  `china_rate` varchar(200) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ups_shipment_services`
--

CREATE TABLE `ups_shipment_services` (
  `id` int(10) UNSIGNED NOT NULL,
  `service` varchar(200) DEFAULT NULL,
  `time` varchar(200) DEFAULT NULL,
  `status` varchar(200) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `unit` varchar(10) NOT NULL DEFAULT 'lb',
  `order_by` int(11) DEFAULT NULL,
  `days` int(11) DEFAULT NULL,
  `time2` varchar(50) DEFAULT NULL,
  `production_flow_system_id` varchar(255) DEFAULT NULL,
  `customer_display_name` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `role_id` bigint(20) UNSIGNED DEFAULT NULL,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `mobile_token` varchar(50) DEFAULT NULL,
  `avatar` varchar(255) DEFAULT 'users/default.png',
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `settings` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `phone` varchar(200) DEFAULT NULL,
  `uuid` text DEFAULT NULL,
  `token` varchar(200) DEFAULT NULL,
  `color` varchar(255) DEFAULT NULL,
  `atten_employee_id` int(11) DEFAULT NULL,
  `stripe_id` varchar(255) DEFAULT NULL,
  `card_brand` varchar(255) DEFAULT NULL,
  `card_last_four` varchar(4) DEFAULT NULL,
  `trial_ends_at` timestamp NULL DEFAULT NULL,
  `device_token` longtext DEFAULT NULL,
  `biotech_employee_id` int(11) DEFAULT NULL,
  `emp_code` varchar(200) DEFAULT NULL,
  `real_name` varchar(200) DEFAULT NULL,
  `layout` varchar(6) DEFAULT 'old',
  `is_active` tinyint(1) DEFAULT 1,
  `allow_password_login` tinyint(4) NOT NULL DEFAULT 0,
  `login_without_location` tinyint(4) NOT NULL DEFAULT 0,
  `holy_screen` tinyint(1) NOT NULL DEFAULT 0,
  `zoho_client_id` varchar(200) DEFAULT NULL,
  `email2` varchar(100) DEFAULT NULL,
  `fcm_device_token` text DEFAULT NULL,
  `rep_color` varchar(255) DEFAULT NULL,
  `show_query_dimensions` tinyint(1) DEFAULT 0,
  `site_data_clear` tinyint(1) DEFAULT 0,
  `last_seen` timestamp NULL DEFAULT NULL,
  `online_status` varchar(200) DEFAULT NULL,
  `token_mylor_quote` varchar(50) DEFAULT NULL,
  `sub_name` varchar(50) DEFAULT NULL,
  `whatsapp` varchar(50) DEFAULT NULL,
  `joining` year(4) NOT NULL DEFAULT 2025,
  `dob` date DEFAULT NULL,
  `company_id` int(11) NOT NULL DEFAULT 1,
  `morning_quote` tinyint(4) NOT NULL DEFAULT 0,
  `afternoon_quote` tinyint(4) NOT NULL DEFAULT 0,
  `production_flow_system_id` varchar(255) DEFAULT NULL,
  `token_design_artifitial` longtext DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `user_assigns`
--

CREATE TABLE `user_assigns` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `manager_id` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `user_ecom_role_periods`
--

CREATE TABLE `user_ecom_role_periods` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `started_at` datetime NOT NULL,
  `ended_at` datetime DEFAULT NULL,
  `changed_by` bigint(20) UNSIGNED DEFAULT NULL,
  `source` varchar(40) NOT NULL DEFAULT 'manual',
  `notes` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `user_logs`
--

CREATE TABLE `user_logs` (
  `id` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `user_reports`
--

CREATE TABLE `user_reports` (
  `id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `user_roles`
--

CREATE TABLE `user_roles` (
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `role_id` bigint(20) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `user_session_fcm_tokens`
--

CREATE TABLE `user_session_fcm_tokens` (
  `id` int(11) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `session_id` varchar(255) NOT NULL,
  `fcm_token` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `user_users`
--

CREATE TABLE `user_users` (
  `id` int(10) UNSIGNED NOT NULL,
  `parent_id` int(11) DEFAULT NULL,
  `child_id` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `us_cities`
--

CREATE TABLE `us_cities` (
  `id` int(11) UNSIGNED NOT NULL,
  `city` varchar(255) DEFAULT NULL,
  `state_id` varchar(255) DEFAULT NULL,
  `state_name` varchar(255) DEFAULT NULL,
  `county_name` varchar(255) DEFAULT NULL,
  `timezone` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `us_customers`
--

CREATE TABLE `us_customers` (
  `id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `us_customer_account_payment_status_detail`
--

CREATE TABLE `us_customer_account_payment_status_detail` (
  `id` int(11) NOT NULL,
  `invoice_id` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_date` timestamp NULL DEFAULT NULL,
  `image` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `payment_status` int(11) NOT NULL DEFAULT 0,
  `user_id` int(11) DEFAULT NULL,
  `customer_id` int(11) DEFAULT NULL,
  `zoho_ref_id` varchar(50) DEFAULT NULL,
  `zoho_sync` tinyint(1) NOT NULL DEFAULT 0,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `payment_head_id` int(11) DEFAULT NULL,
  `commision_month` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `us_customer_invoice`
--

CREATE TABLE `us_customer_invoice` (
  `id` int(10) UNSIGNED NOT NULL,
  `customer_id` int(11) NOT NULL,
  `ship_to` int(11) DEFAULT NULL,
  `date` timestamp NULL DEFAULT NULL,
  `inv_type` varchar(100) DEFAULT NULL,
  `sale_person` varchar(255) DEFAULT NULL,
  `po_num` varchar(255) DEFAULT NULL,
  `ship_via` varchar(255) DEFAULT NULL,
  `expected_delivery_date` date NOT NULL,
  `sub_total` double NOT NULL,
  `tax_per` double DEFAULT 0,
  `tax` double DEFAULT 0,
  `discount_amount` double DEFAULT 0,
  `total` double NOT NULL,
  `terms` text DEFAULT NULL,
  `parent_id` int(11) DEFAULT NULL,
  `payment_transfer` int(11) DEFAULT NULL,
  `attach_proof` varchar(200) DEFAULT NULL,
  `Refrense_number` varchar(200) DEFAULT NULL,
  `status` int(11) NOT NULL DEFAULT 0,
  `quotation_id` int(11) DEFAULT NULL,
  `dollar_rate` double DEFAULT NULL,
  `payment_link` varchar(1000) DEFAULT NULL,
  `link_id` varchar(1000) DEFAULT NULL,
  `stripe_charged_fee` double DEFAULT NULL,
  `detail` varchar(500) DEFAULT NULL,
  `description` varchar(500) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `us_customer_invoice_details`
--

CREATE TABLE `us_customer_invoice_details` (
  `id` int(10) UNSIGNED NOT NULL,
  `invoice_id` int(11) NOT NULL,
  `heading` text DEFAULT NULL,
  `detail` text DEFAULT NULL,
  `unit_quantity` float DEFAULT NULL,
  `unit_price` float DEFAULT NULL,
  `line_total` float DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `us_customer_order`
--

CREATE TABLE `us_customer_order` (
  `id` int(10) UNSIGNED NOT NULL,
  `ref_order_id` int(11) DEFAULT NULL,
  `new_status` int(11) NOT NULL DEFAULT 0,
  `type` int(11) DEFAULT NULL,
  `job_date` date DEFAULT NULL,
  `portal_ship_date` date DEFAULT NULL,
  `portal_carrier` varchar(255) DEFAULT NULL,
  `portal_ship_status` varchar(255) DEFAULT NULL,
  `portal_delivered_date` date DEFAULT NULL,
  `expected_delivery_date` date DEFAULT NULL,
  `customer_id` int(11) DEFAULT NULL,
  `sale_representative_id` int(11) DEFAULT NULL,
  `sale_rep` int(11) DEFAULT NULL,
  `special_requirement` text DEFAULT NULL,
  `quotation_status` int(11) DEFAULT 0,
  `dimension` varchar(500) DEFAULT NULL,
  `image` varchar(200) DEFAULT NULL,
  `first` varchar(200) DEFAULT NULL,
  `glass` varchar(250) DEFAULT NULL,
  `bossing` varchar(500) DEFAULT NULL,
  `cut` text DEFAULT NULL,
  `pasting` varchar(200) DEFAULT NULL,
  `color` varchar(100) DEFAULT NULL,
  `unit` varchar(50) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `sku_name` text DEFAULT NULL,
  `sku_qty` varchar(655) DEFAULT NULL,
  `order_urgency` int(11) DEFAULT NULL,
  `child_resistant` int(11) DEFAULT NULL,
  `tear_notch` int(11) DEFAULT NULL,
  `zipper` int(11) DEFAULT NULL,
  `hanghole` int(11) DEFAULT NULL,
  `hole` varchar(100) DEFAULT NULL,
  `layer` varchar(500) DEFAULT NULL,
  `thickness` varchar(100) DEFAULT NULL,
  `layer_no` varchar(50) DEFAULT NULL,
  `inv_no` int(11) DEFAULT NULL,
  `inv_image` varchar(1000) DEFAULT NULL,
  `inv_ref` varchar(200) DEFAULT NULL,
  `inv_amount` int(11) DEFAULT NULL,
  `vendor_inv_status` int(11) DEFAULT 0,
  `paking_status` int(11) DEFAULT 0,
  `tracking_status` int(11) DEFAULT 0,
  `pdf_id` int(11) DEFAULT NULL,
  `invoice_detail_id` int(11) DEFAULT NULL,
  `core_dia` varchar(200) DEFAULT NULL,
  `direction` varchar(200) DEFAULT NULL,
  `thickness_mil` varchar(200) DEFAULT NULL,
  `thickness_micro` varchar(200) DEFAULT NULL,
  `country` int(11) DEFAULT NULL,
  `shipping_id` int(11) DEFAULT NULL,
  `change_shipment` int(11) DEFAULT 0,
  `shipment_status` int(11) DEFAULT 0,
  `assign_vendor` int(11) DEFAULT 0,
  `odoo_id` int(11) DEFAULT NULL,
  `without_payment_status` int(11) DEFAULT 0,
  `without_payment_comment` varchar(200) DEFAULT NULL,
  `manager_address` int(11) DEFAULT 0,
  `is_approve` tinyint(1) NOT NULL DEFAULT 0,
  `is_delivered` tinyint(4) NOT NULL DEFAULT 0,
  `gateout_clear` int(11) NOT NULL DEFAULT 0,
  `production_status` varchar(200) DEFAULT NULL,
  `qc_approve` int(11) NOT NULL DEFAULT 0,
  `biotech_query_id` int(11) DEFAULT NULL,
  `no_of_label_per_roll` varchar(200) DEFAULT NULL,
  `label_type` int(11) DEFAULT NULL,
  `invoice_type` int(11) DEFAULT 0,
  `commercial_order_id` int(11) DEFAULT NULL,
  `biotech_attr_options` varchar(255) DEFAULT NULL,
  `sub_customer_id` varchar(10) DEFAULT NULL,
  `biotech_board_id` varchar(10) DEFAULT NULL,
  `pattern_board_id` varchar(10) DEFAULT NULL,
  `gram` varchar(10) DEFAULT NULL,
  `artwork` text DEFAULT NULL,
  `issues` text DEFAULT NULL,
  `color_wing_order_id` int(11) DEFAULT NULL,
  `nfc_file` varchar(255) DEFAULT NULL,
  `approve_by_manager` int(11) DEFAULT NULL,
  `approval_comments` text DEFAULT NULL,
  `approve_by` int(11) DEFAULT NULL,
  `plan_id` int(11) DEFAULT NULL,
  `ship_status` int(11) DEFAULT 0,
  `odoo_id_new` int(11) DEFAULT NULL,
  `delivery_date` date DEFAULT NULL,
  `ups_shipment_service` int(11) DEFAULT NULL,
  `order_no` int(11) DEFAULT NULL,
  `reprint_order_id` int(11) DEFAULT NULL,
  `customer_qty` text DEFAULT NULL,
  `old_material_id` int(11) DEFAULT NULL,
  `inward_links` text DEFAULT NULL,
  `sync_job_orders` int(11) DEFAULT 0,
  `revision_reason` varchar(255) DEFAULT NULL,
  `revision_comments` varchar(255) DEFAULT NULL,
  `sent_to_we_chat` tinyint(4) DEFAULT 0,
  `we_chat_sent_time` timestamp NULL DEFAULT NULL,
  `enable_reverse` tinyint(1) NOT NULL DEFAULT 0,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `facility_id` int(11) DEFAULT NULL,
  `final_status` int(11) NOT NULL DEFAULT 0,
  `order_type` varchar(255) DEFAULT NULL,
  `production_stage` varchar(100) DEFAULT NULL,
  `combination_id` int(11) DEFAULT NULL,
  `blister_count` int(11) DEFAULT NULL,
  `production_flow_system_id` varchar(255) DEFAULT NULL,
  `duplicate_remarks` text DEFAULT NULL,
  `old_order_no` int(11) DEFAULT NULL,
  `use_stock` tinyint(1) NOT NULL DEFAULT 0,
  `mold_id` int(11) DEFAULT NULL,
  `mold_count` int(11) DEFAULT NULL,
  `production_not_ship` tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `on_hold` tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `hold_reason` text DEFAULT NULL,
  `weight` varchar(50) DEFAULT NULL,
  `secondary_facility` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `us_customer_order_details`
--

CREATE TABLE `us_customer_order_details` (
  `id` int(10) UNSIGNED NOT NULL,
  `us_customer_order_id` int(11) DEFAULT NULL,
  `job_name` varchar(255) DEFAULT NULL,
  `job_type` varchar(255) DEFAULT NULL,
  `board_id` int(11) DEFAULT NULL,
  `gram` double DEFAULT NULL,
  `pattern_id` int(11) DEFAULT NULL,
  `artwork_info` varchar(255) DEFAULT NULL,
  `artwork_note` varchar(255) DEFAULT NULL,
  `unit_quantity` double DEFAULT NULL,
  `unit_price` double DEFAULT NULL,
  `bench_mark` varchar(255) DEFAULT NULL,
  `benchMark_sample` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `pdf_id` int(11) DEFAULT NULL,
  `invoice_detail_id` int(11) DEFAULT NULL,
  `order_no` varchar(12) NOT NULL,
  `box_type` int(11) DEFAULT NULL,
  `barrier_material` varchar(100) DEFAULT NULL,
  `detail_type` varchar(10) DEFAULT NULL,
  `color` varchar(200) DEFAULT NULL,
  `shipping` varchar(100) DEFAULT NULL,
  `ups_service` varchar(10) DEFAULT NULL,
  `thickness_micro` varchar(100) DEFAULT NULL,
  `thickness_mil` varchar(100) DEFAULT NULL,
  `direction` varchar(200) DEFAULT NULL,
  `core_dia` varchar(50) DEFAULT NULL,
  `no_of_label_per_roll` varchar(50) DEFAULT NULL,
  `maximum_roll_dia` varchar(50) DEFAULT NULL,
  `label_type` varchar(50) DEFAULT NULL,
  `hanghole` varchar(50) DEFAULT NULL,
  `hole` varchar(50) DEFAULT NULL,
  `tear_notch` varchar(50) DEFAULT NULL,
  `printing_process` varchar(250) DEFAULT NULL,
  `standard_process` varchar(250) DEFAULT NULL,
  `lamination` varchar(250) DEFAULT NULL,
  `extra_finishes` longtext DEFAULT NULL,
  `zipper` varchar(250) DEFAULT NULL,
  `area` varchar(100) DEFAULT NULL,
  `cad_pdf_id` int(11) DEFAULT NULL,
  `previous_order_ref` varchar(100) DEFAULT NULL,
  `old_material_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `us_customer_order_finishs`
--

CREATE TABLE `us_customer_order_finishs` (
  `id` int(10) UNSIGNED NOT NULL,
  `order_id` int(11) DEFAULT NULL,
  `finish_id` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `us_customer_order_img`
--

CREATE TABLE `us_customer_order_img` (
  `id` int(11) NOT NULL,
  `name` varchar(200) NOT NULL,
  `img_name` varchar(200) DEFAULT NULL,
  `type` varchar(100) NOT NULL,
  `dimension` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL,
  `pasting` varchar(200) DEFAULT NULL,
  `dimension_name` varchar(255) DEFAULT NULL,
  `status` int(11) DEFAULT 0,
  `is_extra_price` tinyint(4) DEFAULT 0,
  `volumatic_show` int(11) DEFAULT 0,
  `color_wing_ref_id` int(11) DEFAULT NULL,
  `dieline_id` varchar(20) DEFAULT NULL,
  `material` varchar(10) DEFAULT NULL,
  `material_name_chinese` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `change_dim_name` varchar(255) DEFAULT NULL,
  `production_flow_system_id` varchar(50) DEFAULT NULL,
  `alt_name` varchar(50) DEFAULT NULL,
  `img_name_new` varchar(255) DEFAULT NULL,
  `img_name_old` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `us_customer_order_img_finishing_options`
--

CREATE TABLE `us_customer_order_img_finishing_options` (
  `id` int(10) UNSIGNED NOT NULL,
  `us_customer_order_img_id` int(11) DEFAULT NULL,
  `finishing_option_id` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `select_type` varchar(255) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `us_customer_order_latests`
--

CREATE TABLE `us_customer_order_latests` (
  `id` int(10) UNSIGNED NOT NULL,
  `ref_order_id` int(11) DEFAULT NULL,
  `job_date` date DEFAULT NULL,
  `customer_id` int(11) DEFAULT NULL,
  `sale_representative_id` int(11) DEFAULT NULL,
  `special_requirement` text DEFAULT NULL,
  `quotation_status` int(11) DEFAULT 0,
  `color` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `dylasis_status` int(11) NOT NULL DEFAULT 0,
  `status_order` int(11) NOT NULL DEFAULT 0,
  `estimate_status` int(11) DEFAULT 0,
  `split` int(11) DEFAULT 1,
  `shipment_id` int(11) DEFAULT NULL,
  `query_project_name` varchar(255) DEFAULT NULL,
  `plan` longtext DEFAULT NULL,
  `processing` tinyint(1) NOT NULL DEFAULT 0,
  `project_id` int(11) DEFAULT NULL,
  `p_id` int(11) DEFAULT NULL,
  `status_for_die` int(1) NOT NULL DEFAULT 1,
  `quote_by` int(11) DEFAULT NULL,
  `tag` int(11) DEFAULT NULL,
  `comment` text DEFAULT NULL,
  `tag_img` longtext DEFAULT NULL,
  `dimensions_on_weight_calculate` varchar(255) DEFAULT NULL,
  `weight_calculate` tinyint(1) NOT NULL DEFAULT 1,
  `quote_date` timestamp NULL DEFAULT NULL,
  `version` int(11) NOT NULL DEFAULT 0,
  `manager_comments` text DEFAULT NULL,
  `designer_id` int(11) DEFAULT 0,
  `last_designer_id` int(11) NOT NULL DEFAULT 0,
  `tags` int(11) DEFAULT NULL,
  `reprint_hold` tinyint(1) NOT NULL DEFAULT 0,
  `ref_invoice` varchar(200) DEFAULT NULL,
  `zoho_ref_id` varchar(50) DEFAULT NULL,
  `quote_ref_id` int(11) DEFAULT NULL,
  `linked_supervisor_quote_id` varchar(255) DEFAULT NULL,
  `zoho_sync` tinyint(1) NOT NULL DEFAULT 0,
  `referral_charge` tinyint(1) NOT NULL DEFAULT 0,
  `credit_charge` tinyint(1) NOT NULL DEFAULT 0,
  `status_active` tinyint(1) NOT NULL DEFAULT 1,
  `david_special_entry` varchar(200) DEFAULT NULL,
  `status_name` varchar(50) DEFAULT NULL,
  `tag_names` text DEFAULT NULL,
  `reprint_reason` text DEFAULT NULL,
  `reprint_faults` varchar(255) DEFAULT NULL,
  `comments_for_manager` text DEFAULT NULL,
  `invoice_update_status` int(11) DEFAULT 0,
  `discuss_with_ceo` tinyint(1) NOT NULL DEFAULT 0,
  `read_check` tinyint(1) NOT NULL DEFAULT 0,
  `additional_tags` text DEFAULT NULL,
  `lead_source` varchar(30) DEFAULT NULL,
  `pricing_attachment_snapshot` text DEFAULT NULL,
  `quick_quote` tinyint(1) NOT NULL DEFAULT 0,
  `sample` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `us_customer_order_latest_details`
--

CREATE TABLE `us_customer_order_latest_details` (
  `id` int(10) UNSIGNED NOT NULL,
  `linked_query_detail_id` bigint(20) UNSIGNED DEFAULT NULL,
  `linked_query_detail_count` int(10) UNSIGNED DEFAULT NULL,
  `us_customer_order_id` int(11) DEFAULT NULL,
  `job_name` varchar(255) DEFAULT NULL,
  `job_type` varchar(255) DEFAULT NULL,
  `board_id` int(11) DEFAULT NULL,
  `bench_mark` varchar(255) DEFAULT NULL,
  `benchMark_sample` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `special_requirement` text DEFAULT NULL,
  `dimension` varchar(500) DEFAULT NULL,
  `image` varchar(200) DEFAULT NULL,
  `first` varchar(200) DEFAULT NULL,
  `glass` varchar(200) DEFAULT NULL,
  `bossing` varchar(100) DEFAULT NULL,
  `cut` varchar(100) DEFAULT NULL,
  `pasting` varchar(200) DEFAULT NULL,
  `color` varchar(100) DEFAULT NULL,
  `unit` varchar(50) DEFAULT NULL,
  `sku_name` longtext DEFAULT NULL,
  `sku_qty` longtext DEFAULT NULL,
  `sku_qty1` longtext DEFAULT NULL,
  `sku_qty2` longtext DEFAULT NULL,
  `sku_qty3` longtext DEFAULT NULL,
  `checkbox` int(11) DEFAULT 0,
  `no_of_qty` int(11) DEFAULT NULL,
  `tiers` tinyint(3) UNSIGNED DEFAULT NULL,
  `sky_child` varchar(200) DEFAULT NULL,
  `area` varchar(100) DEFAULT NULL,
  `file` longtext DEFAULT NULL,
  `price1` varchar(200) DEFAULT NULL,
  `price2` varchar(200) DEFAULT NULL,
  `price3` varchar(200) DEFAULT NULL,
  `order_urgency` varchar(200) DEFAULT NULL,
  `child_resistant` varchar(200) DEFAULT NULL,
  `tear_notch` varchar(200) DEFAULT NULL,
  `zipper` varchar(200) DEFAULT NULL,
  `hanghole` varchar(200) DEFAULT NULL,
  `hole` varchar(50) DEFAULT NULL,
  `layer` varchar(200) DEFAULT NULL,
  `thickness` varchar(200) DEFAULT NULL,
  `layer_no` int(11) DEFAULT NULL,
  `type` int(11) DEFAULT NULL,
  `unit_cost1` varchar(200) DEFAULT NULL,
  `actual_cost1` varchar(200) DEFAULT NULL,
  `actual_cost2` varchar(200) DEFAULT NULL,
  `actual_cost3` varchar(200) DEFAULT NULL,
  `unit_cost2` varchar(200) DEFAULT NULL,
  `unit_cost3` varchar(200) DEFAULT NULL,
  `main_type` varchar(555) DEFAULT NULL,
  `extra_finishes` text DEFAULT NULL,
  `barrier_material` varchar(500) DEFAULT NULL,
  `thickness_micro` varchar(500) DEFAULT NULL,
  `thickness_mil` varchar(500) DEFAULT NULL,
  `sample_img` longtext DEFAULT NULL,
  `direction` varchar(500) DEFAULT NULL,
  `core_dia` varchar(200) DEFAULT NULL,
  `lenght` varchar(200) DEFAULT NULL,
  `width` varchar(200) DEFAULT NULL,
  `height` varchar(200) DEFAULT NULL,
  `shipping` varchar(200) DEFAULT NULL,
  `time` varchar(200) DEFAULT NULL,
  `ups_service` varchar(200) DEFAULT NULL,
  `printing_option_check` longtext DEFAULT NULL,
  `shipping_charges` varchar(200) DEFAULT '0.',
  `process` int(11) DEFAULT 0,
  `no_of_label_per_roll` varchar(200) DEFAULT NULL,
  `label_type` int(11) DEFAULT NULL,
  `order_no` int(200) NOT NULL,
  `edit_type` int(11) NOT NULL DEFAULT 1,
  `product_cost` varchar(200) DEFAULT NULL,
  `shipment_cost_unit` varchar(200) DEFAULT NULL,
  `final_cost` varchar(200) DEFAULT NULL,
  `wps` varchar(200) DEFAULT NULL,
  `single_unit_weight` varchar(200) DEFAULT NULL,
  `log_detail` longtext DEFAULT NULL,
  `country_source_id` varchar(200) DEFAULT NULL,
  `sheet_ups` int(11) DEFAULT 6,
  `extra_prices` text DEFAULT NULL,
  `pr_total` text DEFAULT NULL,
  `xml_request` tinyint(4) NOT NULL DEFAULT 0,
  `dxf_file_path` longtext DEFAULT NULL,
  `dxf_file_path_2` longtext DEFAULT NULL,
  `dfx_firebase_file` longtext DEFAULT NULL,
  `query_project_name` varchar(255) DEFAULT NULL,
  `shipment_cost_per_kg` text DEFAULT NULL,
  `total_shipment_cost` text DEFAULT NULL,
  `product_cost_per_kg` text DEFAULT NULL,
  `total_product_cost` text DEFAULT NULL,
  `total_unit_price` text DEFAULT NULL,
  `premium_percentage` text DEFAULT NULL,
  `premium_amount` text DEFAULT NULL,
  `ai_price_suggestions` text DEFAULT NULL,
  `machineused` text DEFAULT NULL,
  `groupcheck` varchar(200) NOT NULL DEFAULT '',
  `old_suggested` varchar(255) DEFAULT NULL,
  `old_final_cost` varchar(255) DEFAULT NULL,
  `old_total` varchar(255) DEFAULT NULL,
  `plans` varchar(255) DEFAULT NULL,
  `die_length` decimal(20,0) DEFAULT NULL,
  `die_width` decimal(20,0) DEFAULT NULL,
  `dfx_firebase_file_2` longtext DEFAULT NULL,
  `processing` text DEFAULT NULL,
  `rec_die` longtext DEFAULT NULL,
  `sample_create` varchar(200) DEFAULT NULL,
  `cad_no` varchar(200) DEFAULT NULL,
  `pdf_id` int(11) DEFAULT NULL,
  `old_suggested_price` longtext DEFAULT NULL,
  `old_detail_id` int(11) DEFAULT NULL,
  `estimate_tier` int(11) DEFAULT NULL,
  `previous_finishes` text DEFAULT NULL,
  `previous_length_width_height` varchar(255) DEFAULT NULL,
  `weight_calculate_other` varchar(255) DEFAULT NULL,
  `dxf_file_path_3` longtext DEFAULT NULL,
  `dfx_firebase_file_3` longtext DEFAULT NULL,
  `dxf_file_path_4` longtext DEFAULT NULL,
  `dfx_firebase_file_4` longtext DEFAULT NULL,
  `startup_charges` varchar(100) NOT NULL DEFAULT '0',
  `referral_unitprice` text DEFAULT NULL,
  `referral_totalprice` text DEFAULT NULL,
  `maximum_roll_dia` varchar(20) DEFAULT NULL,
  `old_micron` int(11) DEFAULT NULL,
  `old_area` float DEFAULT NULL,
  `production_country` int(11) DEFAULT NULL,
  `tier_production_countries` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`tier_production_countries`)),
  `final_unit_price1` varchar(20) DEFAULT NULL,
  `final_unit_price2` varchar(20) DEFAULT NULL,
  `final_unit_price3` varchar(20) DEFAULT NULL,
  `final_price1` varchar(20) DEFAULT NULL,
  `final_price2` varchar(20) DEFAULT NULL,
  `final_price3` varchar(20) DEFAULT NULL,
  `referral_percentage` varchar(20) DEFAULT NULL,
  `print_machine` varchar(100) DEFAULT NULL,
  `area_required` tinyint(1) NOT NULL DEFAULT 0,
  `area_auto` tinyint(1) NOT NULL DEFAULT 0,
  `dim_after_process` varchar(50) DEFAULT NULL,
  `process_auto` tinyint(1) NOT NULL DEFAULT 0,
  `zoho_ref_id` varchar(50) DEFAULT NULL,
  `design_id` int(11) DEFAULT NULL,
  `previous_order_ref` varchar(50) DEFAULT NULL,
  `credit_unitprice` varchar(50) DEFAULT NULL,
  `credit_totalprice` varchar(50) DEFAULT NULL,
  `selected_tier` varchar(255) DEFAULT NULL,
  `discount_on_ecomm` varchar(200) DEFAULT NULL,
  `reprint_order_id` int(11) DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `same_qty_found` text DEFAULT NULL,
  `dimensions_1dp` varchar(255) DEFAULT NULL,
  `blister_count` int(11) DEFAULT NULL,
  `no_of_ups_peptide_strip` varchar(100) DEFAULT NULL,
  `mold_count` int(11) DEFAULT NULL,
  `secondary_facilities` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `us_customer_order_latest_detail_finishings`
--

CREATE TABLE `us_customer_order_latest_detail_finishings` (
  `id` int(10) UNSIGNED NOT NULL,
  `query_id` int(11) DEFAULT NULL,
  `detail_id` int(11) DEFAULT NULL,
  `finishing_option_id` int(11) DEFAULT NULL,
  `type_id` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `type` varchar(200) DEFAULT NULL,
  `status` int(11) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `us_customer_order_packing_lists`
--

CREATE TABLE `us_customer_order_packing_lists` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `us_customer_order_id` bigint(20) UNSIGNED NOT NULL,
  `packing_list_id` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `us_customer_quotations`
--

CREATE TABLE `us_customer_quotations` (
  `id` int(10) UNSIGNED NOT NULL,
  `customer_id` int(11) NOT NULL,
  `ship_to` int(11) DEFAULT NULL,
  `date` date NOT NULL,
  `inv_type` varchar(100) NOT NULL,
  `sale_person` varchar(255) DEFAULT NULL,
  `po_num` varchar(255) DEFAULT NULL,
  `ship_via` varchar(255) DEFAULT NULL,
  `expected_delivery_date` date NOT NULL,
  `sub_total` float NOT NULL,
  `tax_per` float DEFAULT 0,
  `tax` float DEFAULT 0,
  `discount_amount` float DEFAULT 0,
  `total` float NOT NULL,
  `terms` text DEFAULT NULL,
  `status_migrate` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `banks` int(11) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `us_customer_quotations_details`
--

CREATE TABLE `us_customer_quotations_details` (
  `id` int(10) UNSIGNED NOT NULL,
  `quotation_id` int(11) NOT NULL,
  `heading` text DEFAULT NULL,
  `detail` text DEFAULT NULL,
  `unit_quantity` float DEFAULT NULL,
  `unit_price` float DEFAULT NULL,
  `line_total` float DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `us_cus_order_detail_job_processes`
--

CREATE TABLE `us_cus_order_detail_job_processes` (
  `id` int(10) UNSIGNED NOT NULL,
  `us_cus_order_detail_id` int(11) DEFAULT NULL,
  `job_process` varchar(255) DEFAULT NULL,
  `name` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `us_estimate_invoice`
--

CREATE TABLE `us_estimate_invoice` (
  `id` int(10) UNSIGNED NOT NULL,
  `customer_id` int(11) NOT NULL,
  `ship_to` int(11) DEFAULT NULL,
  `date` timestamp NULL DEFAULT NULL,
  `inv_type` varchar(100) DEFAULT NULL,
  `sale_person` varchar(255) DEFAULT NULL,
  `sale_rep` int(11) DEFAULT NULL,
  `po_num` varchar(255) DEFAULT NULL,
  `ship_via` varchar(255) DEFAULT NULL,
  `sub_total` float NOT NULL,
  `tax_per` float DEFAULT 0,
  `tax` float DEFAULT 0,
  `discount_amount` float DEFAULT 0,
  `total` float NOT NULL,
  `terms` text DEFAULT NULL,
  `parent_id` int(11) DEFAULT NULL,
  `payment_transfer` int(11) DEFAULT NULL,
  `attach_proof` varchar(200) DEFAULT NULL,
  `Refrense_number` varchar(200) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `status` int(11) NOT NULL DEFAULT 0,
  `payment_status_detail_id` int(11) DEFAULT NULL,
  `payment_link` varchar(200) DEFAULT NULL,
  `link_id` varchar(200) DEFAULT NULL,
  `json` longtext DEFAULT NULL,
  `stripe_charged_fee` varchar(200) DEFAULT NULL,
  `detail` varchar(200) DEFAULT NULL,
  `description` varchar(200) DEFAULT NULL,
  `banks` int(11) DEFAULT 1,
  `payment_terms` text DEFAULT NULL,
  `invoice_type` int(11) NOT NULL DEFAULT 0,
  `zoho_ref_type` varchar(255) DEFAULT NULL,
  `zoho_ref_id` varchar(255) DEFAULT NULL,
  `sync` tinyint(1) NOT NULL DEFAULT 1,
  `exwork` int(11) NOT NULL DEFAULT 0,
  `shipping` float NOT NULL DEFAULT 0,
  `ups_shipment_service_id` int(11) DEFAULT NULL,
  `tags` int(11) DEFAULT NULL,
  `ref_invoice` int(11) DEFAULT NULL,
  `referral_percentage` double DEFAULT NULL,
  `commission_amount` int(11) DEFAULT NULL,
  `commision_percentage` varchar(200) DEFAULT NULL,
  `superseded_at` timestamp NULL DEFAULT NULL,
  `superseded_by_qcr_id` bigint(20) UNSIGNED DEFAULT NULL,
  `sample` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `us_estimate_invoice_details`
--

CREATE TABLE `us_estimate_invoice_details` (
  `id` int(10) UNSIGNED NOT NULL,
  `invoice_id` int(11) NOT NULL,
  `heading` text DEFAULT NULL,
  `detail` longtext DEFAULT NULL,
  `unit_quantity` float DEFAULT NULL,
  `json` longtext DEFAULT NULL,
  `unit_price` float DEFAULT NULL,
  `line_total` float DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `query_detail_id` int(11) DEFAULT NULL,
  `pdf_id` int(11) DEFAULT NULL,
  `pdf_status` int(11) DEFAULT 0,
  `order_no` varchar(12) NOT NULL DEFAULT '0',
  `query_type_id` int(11) DEFAULT NULL,
  `die_cad_no` varchar(200) DEFAULT NULL,
  `ship_to` int(11) DEFAULT NULL,
  `selectedtier` varchar(200) DEFAULT NULL,
  `air` varchar(10) NOT NULL DEFAULT '0',
  `occean` varchar(10) NOT NULL DEFAULT '0',
  `weight` varchar(200) DEFAULT NULL,
  `shipping` float DEFAULT 0,
  `air_shipment_price` float NOT NULL DEFAULT 0,
  `occean_shipment_price` float NOT NULL DEFAULT 0,
  `per_kg_cost_air` float NOT NULL DEFAULT 0,
  `per_kg_cost_occean` float NOT NULL DEFAULT 0,
  `cal_per_kg_cost_air` float NOT NULL DEFAULT 0,
  `cal_per_kg_cost_occean` float NOT NULL DEFAULT 0,
  `flat_ship` varchar(255) DEFAULT NULL,
  `expected_country` varchar(11) DEFAULT NULL,
  `type` varchar(200) DEFAULT NULL,
  `plan_id` int(11) DEFAULT NULL,
  `volumatic_weight` varchar(200) DEFAULT NULL,
  `simple_weight` varchar(200) DEFAULT NULL,
  `referral_percentage` varchar(200) DEFAULT NULL,
  `print_machine` varchar(20) DEFAULT NULL,
  `plan_name` varchar(50) DEFAULT NULL,
  `air_time` varchar(70) DEFAULT NULL,
  `ocean_time` varchar(70) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `us_estimate_invoice_finishings`
--

CREATE TABLE `us_estimate_invoice_finishings` (
  `id` int(11) NOT NULL,
  `invoice_id` int(11) NOT NULL,
  `detail_id` int(11) NOT NULL,
  `finishing_option_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL,
  `color` varchar(200) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `us_exhibitions`
--

CREATE TABLE `us_exhibitions` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(255) DEFAULT NULL,
  `country` varchar(255) DEFAULT NULL,
  `color` varchar(100) NOT NULL DEFAULT 'white',
  `bg_color` varchar(100) NOT NULL DEFAULT '#00c0ef',
  `icon` varchar(120) DEFAULT NULL,
  `from` date DEFAULT NULL,
  `to` date DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `us_exhibition_leads`
--

CREATE TABLE `us_exhibition_leads` (
  `id` int(10) UNSIGNED NOT NULL,
  `exhibition_id` int(11) NOT NULL,
  `front_picture` longtext DEFAULT NULL,
  `back_picture` longtext DEFAULT NULL,
  `company_name` varchar(255) DEFAULT NULL,
  `contact_person_name` varchar(255) DEFAULT NULL,
  `office_number` varchar(255) DEFAULT NULL,
  `mobile_number` varchar(255) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `website` varchar(255) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `city` varchar(255) DEFAULT NULL,
  `zipcode` varchar(255) DEFAULT NULL,
  `state` varchar(255) DEFAULT NULL,
  `interested_in` varchar(255) DEFAULT NULL,
  `priority` varchar(255) DEFAULT NULL,
  `comments` text DEFAULT NULL,
  `base64` varchar(100) DEFAULT 'no',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `us_materials`
--

CREATE TABLE `us_materials` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(200) NOT NULL,
  `type` int(11) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `us_orders`
--

CREATE TABLE `us_orders` (
  `id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `us_order_materials`
--

CREATE TABLE `us_order_materials` (
  `id` int(11) NOT NULL,
  `product_name` varchar(200) DEFAULT NULL,
  `thickness` varchar(50) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `gram` int(11) DEFAULT NULL,
  `type` int(11) DEFAULT NULL,
  `show` varchar(200) DEFAULT NULL,
  `biotech_pattern_id` int(11) DEFAULT NULL,
  `biotech_board_id` int(11) DEFAULT NULL,
  `active` int(11) NOT NULL DEFAULT 1,
  `color_wing_ref_id` int(11) DEFAULT NULL,
  `biotech_gramage` varchar(200) DEFAULT NULL,
  `alufoil` tinyint(1) NOT NULL DEFAULT 0,
  `carrugated` int(11) DEFAULT NULL,
  `production_flow_system_id` varchar(50) DEFAULT NULL,
  `tags` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `us_order_packing_lists`
--

CREATE TABLE `us_order_packing_lists` (
  `id` int(10) UNSIGNED NOT NULL,
  `ref_no` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `ship_to` int(11) DEFAULT NULL,
  `date` varchar(100) DEFAULT NULL,
  `ship_via` varchar(255) DEFAULT NULL,
  `waybill_no` varchar(200) DEFAULT NULL,
  `special_requirement` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `order_id` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `status` int(11) DEFAULT 0,
  `inv_status` int(11) DEFAULT 0,
  `icbc_id` int(11) DEFAULT NULL,
  `icbc_inv_id` int(11) DEFAULT NULL,
  `change_shipment` int(11) DEFAULT 0,
  `vendor_id` int(11) DEFAULT 0,
  `country_type` tinyint(4) DEFAULT NULL,
  `cartons_scanned` text DEFAULT NULL,
  `extra` int(11) NOT NULL DEFAULT 0,
  `customer_pickup` int(11) NOT NULL DEFAULT 0,
  `is_delivered` int(11) NOT NULL DEFAULT 0,
  `process_check` int(11) NOT NULL DEFAULT 0,
  `manual_delivery_status` varchar(100) DEFAULT NULL,
  `manual_delivery_date` date DEFAULT NULL,
  `manual_ship_date` date DEFAULT NULL,
  `colorwing_approval` tinyint(1) NOT NULL DEFAULT 1,
  `parent_id` int(11) DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `us_order_packing_list_details`
--

CREATE TABLE `us_order_packing_list_details` (
  `id` int(10) UNSIGNED NOT NULL,
  `us_packing_list_id` int(11) NOT NULL,
  `commodity` text DEFAULT NULL,
  `wt_per_ctn` varchar(800) DEFAULT NULL,
  `dimsL` float DEFAULT NULL,
  `dimsW` float DEFAULT NULL,
  `dimsH` float DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `qty` varchar(800) DEFAULT NULL,
  `box_type_id` varchar(50) DEFAULT NULL,
  `no_of_ctn` varchar(200) DEFAULT NULL,
  `icbc_inv_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `us_order_packing_list_orders`
--

CREATE TABLE `us_order_packing_list_orders` (
  `id` int(10) UNSIGNED NOT NULL,
  `order_id` int(11) DEFAULT NULL,
  `packing_list_id` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `us_packing_lists`
--

CREATE TABLE `us_packing_lists` (
  `id` int(10) UNSIGNED NOT NULL,
  `ref_no` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `ship_to` int(11) DEFAULT NULL,
  `date` varchar(100) DEFAULT NULL,
  `ship_via` varchar(255) DEFAULT NULL,
  `waybill_no` varchar(200) DEFAULT NULL,
  `special_requirement` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `type` varchar(100) DEFAULT NULL,
  `shipment_id` int(11) DEFAULT NULL,
  `inv_no` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `us_packing_list_details`
--

CREATE TABLE `us_packing_list_details` (
  `id` int(10) UNSIGNED NOT NULL,
  `us_packing_list_id` int(11) NOT NULL,
  `commodity` text DEFAULT NULL,
  `no_of_ctn` int(11) NOT NULL,
  `qty_per_ctn` int(11) DEFAULT NULL,
  `wt_per_ctn` float DEFAULT NULL,
  `dimsL` float DEFAULT NULL,
  `dimsW` float NOT NULL,
  `dimsH` float NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `type` varchar(100) DEFAULT NULL,
  `box_type_id` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `us_querys`
--

CREATE TABLE `us_querys` (
  `id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `us_query_to_quotation`
--

CREATE TABLE `us_query_to_quotation` (
  `id` int(11) NOT NULL,
  `customer_id` int(11) DEFAULT NULL,
  `sale_representative_id` int(11) DEFAULT NULL,
  `special_requirement` text DEFAULT NULL,
  `job_date` date DEFAULT NULL,
  `ref_order_id` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `expected_delivery_date` date DEFAULT NULL,
  `estimate_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `us_query_to_quotation_details`
--

CREATE TABLE `us_query_to_quotation_details` (
  `id` int(11) NOT NULL,
  `us_query_to_quotation_id` int(11) DEFAULT NULL,
  `job_name` varchar(255) DEFAULT NULL,
  `job_type` varchar(255) DEFAULT NULL,
  `board_id` int(11) DEFAULT NULL,
  `gram` double DEFAULT NULL,
  `pattern_id` int(11) DEFAULT NULL,
  `artwork_info` varchar(255) DEFAULT NULL,
  `artwork_note` varchar(255) DEFAULT NULL,
  `unit_quantity` double DEFAULT NULL,
  `unit_price` double DEFAULT NULL,
  `bench_mark` varchar(255) DEFAULT NULL,
  `benchMark_sample` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `special_requirement` text DEFAULT NULL,
  `dimension` varchar(500) DEFAULT NULL,
  `image` varchar(200) DEFAULT NULL,
  `first` varchar(200) DEFAULT NULL,
  `glass` varchar(100) DEFAULT NULL,
  `bossing` varchar(100) DEFAULT NULL,
  `cut` varchar(100) DEFAULT NULL,
  `pasting` varchar(200) DEFAULT NULL,
  `color` varchar(100) DEFAULT NULL,
  `unit` varchar(50) DEFAULT NULL,
  `sku_name` varchar(500) DEFAULT NULL,
  `sku_qty` varchar(255) DEFAULT NULL,
  `sku_qty1` varchar(255) DEFAULT NULL,
  `sku_qty2` varchar(255) DEFAULT NULL,
  `sku_qty3` varchar(255) DEFAULT NULL,
  `checkbox` int(11) DEFAULT 0,
  `no_of_qty` int(11) DEFAULT NULL,
  `sky_child` varchar(200) DEFAULT NULL,
  `area` varchar(100) DEFAULT NULL,
  `file` longtext DEFAULT NULL,
  `price1` varchar(100) DEFAULT NULL,
  `price2` varchar(100) DEFAULT NULL,
  `price3` varchar(100) DEFAULT NULL,
  `type` int(11) DEFAULT NULL,
  `order_urgency` int(11) DEFAULT NULL,
  `child_resistant` int(11) DEFAULT NULL,
  `tear_notch` int(11) DEFAULT NULL,
  `zipper` int(11) DEFAULT NULL,
  `hanghole` int(11) DEFAULT NULL,
  `layer_no` int(11) DEFAULT NULL,
  `thickness` varchar(200) DEFAULT NULL,
  `layer` varchar(200) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `us_shipment_tracking`
--

CREATE TABLE `us_shipment_tracking` (
  `id` int(10) UNSIGNED NOT NULL,
  `customer_id` int(11) DEFAULT NULL,
  `tracking_number` varchar(255) DEFAULT NULL,
  `inv_no` int(100) DEFAULT NULL,
  `type` varchar(100) NOT NULL,
  `refrence` varchar(300) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `no_of_packages` varchar(200) DEFAULT NULL,
  `pending_pieces` varchar(200) DEFAULT NULL,
  `ship_date` date DEFAULT NULL,
  `delivery_date` timestamp NULL DEFAULT NULL,
  `exp_date` date DEFAULT NULL,
  `exp_date_check` int(11) DEFAULT NULL,
  `status` int(11) NOT NULL DEFAULT 0,
  `json` longtext DEFAULT NULL,
  `packing_id` int(11) DEFAULT NULL,
  `procees_check` int(11) NOT NULL DEFAULT 0,
  `ship_via` varchar(100) DEFAULT 'ups'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `us_shipment_tracking_packing_lists`
--

CREATE TABLE `us_shipment_tracking_packing_lists` (
  `id` int(10) UNSIGNED NOT NULL,
  `us_shipment_tracking_id` int(10) UNSIGNED NOT NULL,
  `packing_list_id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `us_shipment_transit_check`
--

CREATE TABLE `us_shipment_transit_check` (
  `id` int(11) NOT NULL,
  `us_shipment_tracking_id` int(11) DEFAULT NULL,
  `invoice_id` varchar(60) DEFAULT NULL,
  `tracking_no` varchar(50) DEFAULT NULL,
  `customer_id` varchar(50) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `uv_drip_off_pricings`
--

CREATE TABLE `uv_drip_off_pricings` (
  `id` int(11) NOT NULL,
  `press_size_id` int(11) NOT NULL,
  `printing_type` varchar(50) NOT NULL,
  `min_sheets` int(11) DEFAULT NULL,
  `max_sheets` int(11) DEFAULT NULL,
  `price` decimal(10,2) DEFAULT NULL,
  `per_sheet_price` decimal(10,2) DEFAULT NULL,
  `drip_off_charge_per_sqm` decimal(10,2) DEFAULT NULL,
  `pantone_extra` decimal(10,2) DEFAULT NULL,
  `startup_cost` float DEFAULT 0,
  `white` int(11) NOT NULL DEFAULT 0,
  `cmyk` int(11) NOT NULL DEFAULT 0,
  `panton` int(11) NOT NULL DEFAULT 0,
  `drip_off` int(11) NOT NULL DEFAULT 0,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `uv_printing_pricings`
--

CREATE TABLE `uv_printing_pricings` (
  `id` int(11) NOT NULL,
  `press_size_id` int(11) NOT NULL,
  `printing_type` varchar(50) NOT NULL,
  `min_sheets` int(11) DEFAULT NULL,
  `max_sheets` int(11) DEFAULT NULL,
  `price` decimal(10,2) DEFAULT NULL,
  `per_sheet_price` decimal(10,2) DEFAULT NULL,
  `drip_off_charge_per_sqm` decimal(10,2) DEFAULT NULL,
  `panton_per_extra` varchar(50) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `white` int(11) NOT NULL DEFAULT 0,
  `cmyk` int(11) NOT NULL DEFAULT 0,
  `panton` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `vendors`
--

CREATE TABLE `vendors` (
  `id` int(10) UNSIGNED NOT NULL,
  `vendor_category` varchar(222) DEFAULT NULL,
  `f_name` varchar(255) DEFAULT NULL,
  `l_name` varchar(255) DEFAULT NULL,
  `vendor_company` varchar(255) DEFAULT NULL,
  `street` varchar(255) DEFAULT NULL,
  `city` varchar(255) DEFAULT NULL,
  `state` varchar(255) DEFAULT NULL,
  `postal_name` varchar(255) DEFAULT NULL,
  `country` varchar(255) DEFAULT NULL,
  `note` text DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `phone_no` bigint(20) DEFAULT NULL,
  `mobile_no` bigint(20) DEFAULT NULL,
  `fax_no` bigint(20) DEFAULT NULL,
  `others` varchar(255) DEFAULT NULL,
  `web_link` varchar(255) DEFAULT NULL,
  `terms` varchar(50) DEFAULT NULL,
  `opening_balance` int(50) DEFAULT NULL,
  `as_of` date DEFAULT NULL,
  `account_no` varchar(100) DEFAULT NULL,
  `business_id` int(50) DEFAULT NULL,
  `attachment` varchar(255) DEFAULT NULL,
  `vendor_type` varchar(255) DEFAULT NULL,
  `rank` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `odoo_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `vendor_invoices`
--

CREATE TABLE `vendor_invoices` (
  `id` int(10) UNSIGNED NOT NULL,
  `vendor_id` int(11) DEFAULT NULL,
  `customer_id` int(11) DEFAULT NULL,
  `total_qty` varchar(200) DEFAULT NULL,
  `total_weight` varchar(200) DEFAULT NULL,
  `total_amount` varchar(200) DEFAULT NULL,
  `paking_id` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `biotech_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `vendor_pos`
--

CREATE TABLE `vendor_pos` (
  `id` int(10) UNSIGNED NOT NULL,
  `vendor_id` int(11) DEFAULT NULL,
  `date` date DEFAULT NULL,
  `status` int(11) DEFAULT NULL,
  `tags` longtext DEFAULT NULL,
  `customer_id` int(11) DEFAULT NULL,
  `ship_to` int(11) DEFAULT NULL,
  `comment` varchar(200) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `odoo_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `vendor_po_details`
--

CREATE TABLE `vendor_po_details` (
  `id` int(10) UNSIGNED NOT NULL,
  `vendor_po_id` int(11) DEFAULT NULL,
  `item_id` int(11) DEFAULT NULL,
  `description` varchar(200) DEFAULT NULL,
  `rate` varchar(200) DEFAULT NULL,
  `qty` varchar(200) DEFAULT NULL,
  `line_total` varchar(200) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `vendor_products`
--

CREATE TABLE `vendor_products` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(200) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `active` tinyint(4) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `vendor_statuses`
--

CREATE TABLE `vendor_statuses` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(200) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `color` varchar(200) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `vendor_tags`
--

CREATE TABLE `vendor_tags` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(200) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `verifies`
--

CREATE TABLE `verifies` (
  `id` int(10) UNSIGNED NOT NULL,
  `count` int(11) DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `website_invoices`
--

CREATE TABLE `website_invoices` (
  `id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `website_queries`
--

CREATE TABLE `website_queries` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(200) DEFAULT NULL,
  `email` varchar(200) DEFAULT NULL,
  `phone_number` varchar(200) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `type` varchar(200) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `whatsapi_numbers`
--

CREATE TABLE `whatsapi_numbers` (
  `id` int(10) UNSIGNED NOT NULL,
  `mobile_no` varchar(50) DEFAULT NULL,
  `name` varchar(255) DEFAULT NULL,
  `contact_name` varchar(255) NOT NULL,
  `is_active` int(11) NOT NULL DEFAULT 1,
  `wpcustomer_id` int(11) DEFAULT NULL,
  `priority` int(11) NOT NULL DEFAULT 0,
  `type` varchar(30) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `whatsapp_api_messages`
--

CREATE TABLE `whatsapp_api_messages` (
  `id` int(11) NOT NULL,
  `object_id` int(11) DEFAULT NULL,
  `object_type` varchar(255) DEFAULT NULL,
  `message_type` varchar(255) DEFAULT NULL,
  `message_id` varchar(255) DEFAULT NULL,
  `message_body` varchar(255) DEFAULT NULL,
  `response_status` int(11) NOT NULL DEFAULT 0,
  `approval_number` varchar(255) DEFAULT NULL,
  `fromMe` varchar(255) DEFAULT NULL,
  `self` int(11) DEFAULT NULL,
  `isForwarded` int(11) DEFAULT NULL,
  `author` varchar(255) DEFAULT NULL,
  `time` varchar(255) DEFAULT NULL,
  `chatId` varchar(255) DEFAULT NULL,
  `messageNumber` double DEFAULT NULL,
  `type` varchar(255) DEFAULT NULL,
  `senderName` varchar(255) DEFAULT NULL,
  `qoutedMsgBody` varchar(255) DEFAULT NULL,
  `QoutedMsgId` varchar(255) DEFAULT NULL,
  `chatName` varchar(255) DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `whatsapp_chat_logs`
--

CREATE TABLE `whatsapp_chat_logs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `direction` varchar(10) NOT NULL,
  `phone` varchar(32) NOT NULL,
  `name` varchar(120) DEFAULT NULL,
  `message_id` varchar(128) DEFAULT NULL,
  `text` text DEFAULT NULL,
  `button` varchar(255) DEFAULT NULL,
  `file` varchar(255) DEFAULT NULL,
  `ok` tinyint(1) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `whatsapp_contacts`
--

CREATE TABLE `whatsapp_contacts` (
  `id` int(10) UNSIGNED NOT NULL,
  `customer_id` int(11) DEFAULT NULL,
  `name` varchar(200) DEFAULT NULL,
  `number` varchar(255) DEFAULT NULL,
  `photo` varchar(255) DEFAULT NULL,
  `others` varchar(200) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `whatsapp_groups`
--

CREATE TABLE `whatsapp_groups` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(255) DEFAULT NULL,
  `display_name` varchar(255) DEFAULT NULL,
  `description` varchar(255) DEFAULT NULL,
  `ref_no` varchar(255) DEFAULT NULL,
  `is_active` int(11) DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `exhibition_id` int(11) NOT NULL DEFAULT 8
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `whatsapp_group_details`
--

CREATE TABLE `whatsapp_group_details` (
  `id` int(10) UNSIGNED NOT NULL,
  `group_id` int(11) DEFAULT NULL,
  `contact_id` int(11) DEFAULT NULL,
  `contact_name` varchar(255) DEFAULT NULL,
  `approval_right` int(11) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `user_name` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `exhibition_id` varchar(200) DEFAULT '8'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `whatsapp_request_schedulings`
--

CREATE TABLE `whatsapp_request_schedulings` (
  `id` int(10) UNSIGNED NOT NULL,
  `trigger_name` varchar(255) DEFAULT NULL,
  `state` varchar(255) DEFAULT NULL,
  `status` varchar(255) DEFAULT NULL,
  `priority` int(11) DEFAULT NULL,
  `customer_id` int(11) DEFAULT NULL,
  `reload_timer` timestamp NULL DEFAULT current_timestamp(),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `whatsapp_settings`
--

CREATE TABLE `whatsapp_settings` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(255) DEFAULT NULL,
  `data` varchar(255) DEFAULT NULL,
  `status` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `white_list_ips`
--

CREATE TABLE `white_list_ips` (
  `id` int(10) UNSIGNED NOT NULL,
  `ip` varchar(255) DEFAULT NULL,
  `time` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `name` varchar(200) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `work_order_chases`
--

CREATE TABLE `work_order_chases` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `order_id` bigint(20) UNSIGNED NOT NULL,
  `product_kind` varchar(32) DEFAULT NULL,
  `threshold_days` tinyint(3) UNSIGNED NOT NULL DEFAULT 10,
  `status` varchar(32) NOT NULL DEFAULT 'open',
  `delay_reason` text DEFAULT NULL,
  `expected_ship_date` date DEFAULT NULL,
  `next_ask_at` date DEFAULT NULL,
  `unanswered_chase_count` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `last_notified_at` timestamp NULL DEFAULT NULL,
  `closed_at` timestamp NULL DEFAULT NULL,
  `close_reason` varchar(32) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `work_order_chase_logs`
--

CREATE TABLE `work_order_chase_logs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `chase_id` bigint(20) UNSIGNED NOT NULL,
  `action` varchar(32) NOT NULL,
  `meta` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`meta`)),
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `world_cities`
--

CREATE TABLE `world_cities` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(120) NOT NULL,
  `latitude` varchar(30) DEFAULT NULL,
  `longitude` varchar(30) DEFAULT NULL,
  `timezone` varchar(80) DEFAULT NULL,
  `country_id` int(10) UNSIGNED NOT NULL,
  `state_id` int(10) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `world_countries`
--

CREATE TABLE `world_countries` (
  `id` int(11) NOT NULL,
  `name` varchar(50) DEFAULT NULL,
  `country` varchar(100) DEFAULT NULL,
  `iso2` char(2) DEFAULT NULL,
  `iso3` char(3) DEFAULT NULL,
  `phonecode` varchar(32) DEFAULT NULL,
  `capital` varchar(120) DEFAULT NULL,
  `currency` varchar(16) DEFAULT NULL,
  `native` varchar(191) DEFAULT NULL,
  `region` varchar(100) DEFAULT NULL,
  `subregion` varchar(120) DEFAULT NULL,
  `timezones` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`timezones`)),
  `latitude` decimal(10,7) DEFAULT NULL,
  `longitude` decimal(10,7) DEFAULT NULL,
  `emoji` varchar(16) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `world_states`
--

CREATE TABLE `world_states` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(150) NOT NULL,
  `country_id` bigint(20) UNSIGNED NOT NULL,
  `iso2` varchar(10) DEFAULT NULL,
  `native` varchar(255) DEFAULT NULL,
  `latitude` decimal(10,7) DEFAULT NULL,
  `longitude` decimal(10,7) DEFAULT NULL,
  `type` varchar(50) DEFAULT NULL,
  `timezone` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `xml_algorithms`
--

CREATE TABLE `xml_algorithms` (
  `id` int(10) UNSIGNED NOT NULL,
  `default_machine` varchar(50) DEFAULT NULL,
  `pass_choice` varchar(100) DEFAULT NULL,
  `fail_choice` varchar(100) DEFAULT NULL,
  `type` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `xml_layouts`
--

CREATE TABLE `xml_layouts` (
  `id` int(10) UNSIGNED NOT NULL,
  `query_id` int(11) DEFAULT NULL,
  `tier` int(11) DEFAULT NULL,
  `CutSheetSize` varchar(255) DEFAULT NULL,
  `Copies` int(11) DEFAULT NULL,
  `CuttingLength` varchar(255) DEFAULT NULL,
  `CreasingLength` varchar(255) DEFAULT NULL,
  `SheetUsage` varchar(255) DEFAULT NULL,
  `WastageCopies` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `plan_id` int(11) DEFAULT NULL,
  `project_id` int(11) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `Workstyle` varchar(255) DEFAULT NULL,
  `PerforationLength` varchar(255) DEFAULT NULL,
  `TotalStationsCount` varchar(255) DEFAULT NULL,
  `same_die` varchar(255) DEFAULT NULL,
  `layout` text DEFAULT NULL,
  `copy_from` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `xml_machines`
--

CREATE TABLE `xml_machines` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(200) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `color` int(11) DEFAULT NULL,
  `die_cutting` varchar(255) DEFAULT NULL,
  `die_making` varchar(255) DEFAULT NULL,
  `material` varchar(255) DEFAULT NULL,
  `machine_inflow_name` varchar(255) DEFAULT NULL,
  `country` int(11) DEFAULT NULL,
  `file_type` int(11) DEFAULT NULL,
  `location_id` int(11) DEFAULT NULL,
  `max_color` int(11) DEFAULT NULL,
  `qty_check` int(11) DEFAULT NULL,
  `status` tinyint(4) DEFAULT 0,
  `length` varchar(255) DEFAULT NULL,
  `width` varchar(255) DEFAULT NULL,
  `production_country` int(11) NOT NULL DEFAULT 1,
  `pouch_per_min_cost` varchar(200) DEFAULT NULL,
  `pouch_optimum_speed` varchar(200) DEFAULT NULL,
  `printing_per_min_cost` varchar(200) DEFAULT NULL,
  `printing_optimum_speed` varchar(200) DEFAULT NULL,
  `sliting_per_min_cost` varchar(200) DEFAULT NULL,
  `sliting_optimum_speed` varchar(200) DEFAULT NULL,
  `lamination_speed` varchar(200) DEFAULT NULL,
  `lamination_cost` varchar(200) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `xml_placed_objects`
--

CREATE TABLE `xml_placed_objects` (
  `id` int(10) UNSIGNED NOT NULL,
  `xml_layout_id` int(11) DEFAULT NULL,
  `ProductID` varchar(255) DEFAULT NULL,
  `tier` int(11) DEFAULT NULL,
  `ComponentName` varchar(255) DEFAULT NULL,
  `Ups` int(11) DEFAULT NULL,
  `AreaUsage` varchar(20) DEFAULT NULL,
  `RequiredCopies` int(11) DEFAULT NULL,
  `ProducedCopies` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL,
  `order_no` int(11) DEFAULT NULL,
  `sku_id` int(11) DEFAULT NULL,
  `plan_color` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `xml_plans`
--

CREATE TABLE `xml_plans` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(255) DEFAULT NULL,
  `machine` varchar(255) DEFAULT NULL,
  `country` int(11) DEFAULT NULL,
  `group` varchar(255) DEFAULT NULL,
  `gang` tinyint(4) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `zoho_lead_sources`
--

CREATE TABLE `zoho_lead_sources` (
  `id` varchar(30) NOT NULL,
  `display_value` varchar(255) NOT NULL,
  `sequence_number` int(11) NOT NULL,
  `reference_value` varchar(255) DEFAULT NULL,
  `colour_code` varchar(20) DEFAULT NULL,
  `actual_value` varchar(255) DEFAULT NULL,
  `type` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `zoho_quote_ids`
--

CREATE TABLE `zoho_quote_ids` (
  `id` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `zoho_scopes`
--

CREATE TABLE `zoho_scopes` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `zoho_sign_client_profiles`
--

CREATE TABLE `zoho_sign_client_profiles` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `account_name` varchar(255) NOT NULL,
  `account_email` varchar(255) DEFAULT NULL,
  `client_id` varchar(255) NOT NULL,
  `client_secret` text NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `zoho_sign_settings`
--

CREATE TABLE `zoho_sign_settings` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `key` varchar(120) NOT NULL,
  `value` text DEFAULT NULL,
  `is_encrypted` tinyint(1) NOT NULL DEFAULT 0,
  `type` varchar(20) NOT NULL DEFAULT 'string',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `zoho_sign_webhook_events`
--

CREATE TABLE `zoho_sign_webhook_events` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `event_key` char(64) NOT NULL,
  `provider_request_id` varchar(255) DEFAULT NULL,
  `event_type` varchar(255) DEFAULT NULL,
  `payload` longtext NOT NULL,
  `dispatched_at` timestamp NULL DEFAULT NULL,
  `processed_at` timestamp NULL DEFAULT NULL,
  `failed_at` timestamp NULL DEFAULT NULL,
  `error_message` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `zoho_tokens`
--

CREATE TABLE `zoho_tokens` (
  `id` int(10) UNSIGNED NOT NULL,
  `token` varchar(255) DEFAULT NULL,
  `type` enum('refresh_token','access_token') DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `scopes` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `zoho_webhooks`
--

CREATE TABLE `zoho_webhooks` (
  `id` int(10) UNSIGNED NOT NULL,
  `url` varchar(500) DEFAULT NULL,
  `request` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `type` varchar(200) DEFAULT NULL,
  `complete` int(11) NOT NULL DEFAULT 0,
  `ref_id` varchar(200) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `accounts`
--
ALTER TABLE `accounts`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `additional_charges`
--
ALTER TABLE `additional_charges`
  ADD PRIMARY KEY (`id`),
  ADD KEY `press_size_id` (`press_size_id`);

--
-- Indexes for table `additional_tags_quote`
--
ALTER TABLE `additional_tags_quote`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `admin_settings`
--
ALTER TABLE `admin_settings`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `ai_groups`
--
ALTER TABLE `ai_groups`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `all_apps`
--
ALTER TABLE `all_apps`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `all_exhibitions`
--
ALTER TABLE `all_exhibitions`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `api_tokens`
--
ALTER TABLE `api_tokens`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `api_tokens_token_unique` (`token`),
  ADD KEY `api_tokens_user_id_index` (`user_id`),
  ADD KEY `api_tokens_token_index` (`token`);

--
-- Indexes for table `approve_customer_orders`
--
ALTER TABLE `approve_customer_orders`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `area_reports`
--
ALTER TABLE `area_reports`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `artwork_approvals`
--
ALTER TABLE `artwork_approvals`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `artwork_request_logs`
--
ALTER TABLE `artwork_request_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `artwork_request_logs_artwork_id_index` (`artwork_id`),
  ADD KEY `artwork_request_logs_artwork_ref_index` (`artwork_ref`),
  ADD KEY `artwork_request_logs_user_id_index` (`user_id`);

--
-- Indexes for table `artwork_signature_agreements`
--
ALTER TABLE `artwork_signature_agreements`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `artwork_signature_agreements_public_id_unique` (`public_id`),
  ADD UNIQUE KEY `artwork_signature_agreements_agreement_key_unique` (`agreement_key`),
  ADD UNIQUE KEY `artwork_signature_agreements_provider_request_id_unique` (`provider_request_id`),
  ADD KEY `artwork_signatures_revision_lookup` (`pdf_id`,`proof_version`,`provider`),
  ADD KEY `artwork_signature_agreements_pdf_id_index` (`pdf_id`),
  ADD KEY `artwork_signature_agreements_status_index` (`status`);

--
-- Indexes for table `assign_users`
--
ALTER TABLE `assign_users`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `attribute_options`
--
ALTER TABLE `attribute_options`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `audits`
--
ALTER TABLE `audits`
  ADD PRIMARY KEY (`id`),
  ADD KEY `audits_auditable_type_auditable_id_index` (`auditable_type`,`auditable_id`),
  ADD KEY `audits_user_id_user_type_index` (`user_id`,`user_type`),
  ADD KEY `event` (`event`),
  ADD KEY `old_values` (`old_values`(768)),
  ADD KEY `new_values` (`new_values`(768));

--
-- Indexes for table `audit_backups`
--
ALTER TABLE `audit_backups`
  ADD PRIMARY KEY (`id`),
  ADD KEY `audits_auditable_type_auditable_id_index` (`auditable_type`,`auditable_id`),
  ADD KEY `audits_user_id_user_type_index` (`user_id`,`user_type`);

--
-- Indexes for table `banks`
--
ALTER TABLE `banks`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `base_prices`
--
ALTER TABLE `base_prices`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `base_prices_old`
--
ALTER TABLE `base_prices_old`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `base_price_parents`
--
ALTER TABLE `base_price_parents`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `biotech_base_prices`
--
ALTER TABLE `biotech_base_prices`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `biotech_board_pattern_finishes_syncs`
--
ALTER TABLE `biotech_board_pattern_finishes_syncs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `biotech_sync_employees`
--
ALTER TABLE `biotech_sync_employees`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `box_details`
--
ALTER TABLE `box_details`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `box_sizes`
--
ALTER TABLE `box_sizes`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `business_companies`
--
ALTER TABLE `business_companies`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `cad_parents`
--
ALTER TABLE `cad_parents`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `calculate_mylors`
--
ALTER TABLE `calculate_mylors`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `calendar_holidays`
--
ALTER TABLE `calendar_holidays`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD KEY `categories_parent_id_foreign` (`parent_id`);

--
-- Indexes for table `changing_invoices`
--
ALTER TABLE `changing_invoices`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `chat_app_device_tokens`
--
ALTER TABLE `chat_app_device_tokens`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `chat_mylar_costs`
--
ALTER TABLE `chat_mylar_costs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `chat_mylar_costs_chat_id_index` (`chat_id`),
  ADD KEY `chat_mylar_costs_user_id_index` (`user_id`),
  ADD KEY `chat_mylar_costs_product_id_index` (`product_id`),
  ADD KEY `chat_mylar_costs_material_id_index` (`material_id`),
  ADD KEY `chat_mylar_costs_response_status_index` (`response_status`);

--
-- Indexes for table `check_processing_requires`
--
ALTER TABLE `check_processing_requires`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `china_ai_unit_cost_api_logs`
--
ALTER TABLE `china_ai_unit_cost_api_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `china_ai_unit_cost_api_logs_user_id_index` (`user_id`),
  ADD KEY `china_ai_unit_cost_api_logs_product_id_index` (`product_id`),
  ADD KEY `china_ai_unit_cost_api_logs_material_id_index` (`material_id`),
  ADD KEY `china_ai_unit_cost_api_logs_query_id_index` (`query_id`),
  ADD KEY `china_ai_unit_cost_api_logs_query_detail_id_index` (`query_detail_id`),
  ADD KEY `china_ai_unit_cost_api_logs_response_status_index` (`response_status`);

--
-- Indexes for table `china_cost_calculator_logs`
--
ALTER TABLE `china_cost_calculator_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `china_cost_calculator_logs_user_id_index` (`user_id`),
  ADD KEY `china_cost_calculator_logs_action_index` (`action`),
  ADD KEY `china_cost_calculator_logs_product_id_index` (`product_id`),
  ADD KEY `china_cost_calculator_logs_material_id_index` (`material_id`);

--
-- Indexes for table `chinese_layers`
--
ALTER TABLE `chinese_layers`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `chinese_layer_details`
--
ALTER TABLE `chinese_layer_details`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `chinese_part_numbers`
--
ALTER TABLE `chinese_part_numbers`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `clear_image_base_prices`
--
ALTER TABLE `clear_image_base_prices`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `clear_image_boards`
--
ALTER TABLE `clear_image_boards`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `clear_image_cost_calculators`
--
ALTER TABLE `clear_image_cost_calculators`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `cliq_users`
--
ALTER TABLE `cliq_users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `cliq_users_email_id_unique` (`email_id`),
  ADD KEY `cliq_users_zuid_index` (`zuid`),
  ADD KEY `cliq_users_cliq_user_id_index` (`cliq_user_id`),
  ADD KEY `cliq_users_user_id_index` (`user_id`);

--
-- Indexes for table `colorwing_pouch_labour_times`
--
ALTER TABLE `colorwing_pouch_labour_times`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `color_wing_products_synchronizations`
--
ALTER TABLE `color_wing_products_synchronizations`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `combinations`
--
ALTER TABLE `combinations`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `combination_details`
--
ALTER TABLE `combination_details`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `combination_detail_items`
--
ALTER TABLE `combination_detail_items`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `combination_orders`
--
ALTER TABLE `combination_orders`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `combination_process_activities`
--
ALTER TABLE `combination_process_activities`
  ADD PRIMARY KEY (`id`),
  ADD KEY `cpa_combination_id` (`combination_id`),
  ADD KEY `cpa_process_id` (`process_id`);

--
-- Indexes for table `combination_process_logs`
--
ALTER TABLE `combination_process_logs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `cpl_detail_process_unique` (`combination_id`,`combination_detail_id`,`process_id`),
  ADD KEY `cpl_combination_id` (`combination_id`),
  ADD KEY `cpl_process_id` (`process_id`);

--
-- Indexes for table `combination_sub_processes`
--
ALTER TABLE `combination_sub_processes`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `comments`
--
ALTER TABLE `comments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `comments_module_type_index` (`module_type`),
  ADD KEY `comments_module_id_index` (`module_id`),
  ADD KEY `comments_sender_id_index` (`sender_id`);

--
-- Indexes for table `commercial_orders`
--
ALTER TABLE `commercial_orders`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `commercial_orders_ignor_ids`
--
ALTER TABLE `commercial_orders_ignor_ids`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `commercial_order_categories`
--
ALTER TABLE `commercial_order_categories`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `commercial_order_details`
--
ALTER TABLE `commercial_order_details`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `commercial_order_products`
--
ALTER TABLE `commercial_order_products`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `commercial_order_tokens`
--
ALTER TABLE `commercial_order_tokens`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `commodities`
--
ALTER TABLE `commodities`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `company_details`
--
ALTER TABLE `company_details`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `complete_invoices`
--
ALTER TABLE `complete_invoices`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `complete_orders`
--
ALTER TABLE `complete_orders`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `contacts`
--
ALTER TABLE `contacts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `contact_infos`
--
ALTER TABLE `contact_infos`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `country`
--
ALTER TABLE `country`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `country_currencies`
--
ALTER TABLE `country_currencies`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `country_sources`
--
ALTER TABLE `country_sources`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `country_sources_xml_machine`
--
ALTER TABLE `country_sources_xml_machine`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `crm_representatives`
--
ALTER TABLE `crm_representatives`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `currency`
--
ALTER TABLE `currency`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `customers`
--
ALTER TABLE `customers`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_erp_update` (`erp_update`),
  ADD KEY `idx_company_id` (`company_id`),
  ADD KEY `idx_odoo_id` (`odoo_id`),
  ADD KEY `idx_sale_representative` (`sale_representative`),
  ADD KEY `customers_bd_id_index` (`bd_id`),
  ADD KEY `customers_eligible_for_conversion_index` (`eligible_for_conversion`),
  ADD KEY `customers_cloned_from_customer_id_index` (`cloned_from_customer_id`);

--
-- Indexes for table `customer_360_ai_analysis`
--
ALTER TABLE `customer_360_ai_analysis`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `customer_aging_reports`
--
ALTER TABLE `customer_aging_reports`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `customer_bd_edit_grants`
--
ALTER TABLE `customer_bd_edit_grants`
  ADD PRIMARY KEY (`id`),
  ADD KEY `customer_bd_edit_grants_customer_id_index` (`customer_id`),
  ADD KEY `customer_bd_edit_grants_sale_representative_id_index` (`sale_representative_id`),
  ADD KEY `customer_bd_edit_grants_batch_key_index` (`batch_key`),
  ADD KEY `customer_bd_edit_grants_bd_id_index` (`bd_id`),
  ADD KEY `customer_bd_edit_grants_granted_by_index` (`granted_by`);

--
-- Indexes for table `customer_conversion_round_robin`
--
ALTER TABLE `customer_conversion_round_robin`
  ADD PRIMARY KEY (`id`),
  ADD KEY `customer_conversion_round_robin_last_assigned_user_id_index` (`last_assigned_user_id`),
  ADD KEY `customer_conversion_round_robin_last_customer_id_index` (`last_customer_id`);

--
-- Indexes for table `customer_ledgers`
--
ALTER TABLE `customer_ledgers`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `customer_orders`
--
ALTER TABLE `customer_orders`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `customer_owner_transfers`
--
ALTER TABLE `customer_owner_transfers`
  ADD PRIMARY KEY (`id`),
  ADD KEY `customer_owner_transfers_customer_id_index` (`customer_id`),
  ADD KEY `customer_owner_transfers_from_owner_id_index` (`from_owner_id`),
  ADD KEY `customer_owner_transfers_to_owner_id_index` (`to_owner_id`),
  ADD KEY `customer_owner_transfers_transferred_by_index` (`transferred_by`);

--
-- Indexes for table `customer_payment_methods`
--
ALTER TABLE `customer_payment_methods`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `customer_products`
--
ALTER TABLE `customer_products`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `customer_products_product_unique` (`product`);

--
-- Indexes for table `customer_reports`
--
ALTER TABLE `customer_reports`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `customer_report_cache`
--
ALTER TABLE `customer_report_cache`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `customer_date_unique` (`customer_id`,`report_date`),
  ADD KEY `idx_customer_id` (`customer_id`),
  ADD KEY `customer_report_date_index` (`customer_id`,`report_date`);

--
-- Indexes for table `customer_ship_tos`
--
ALTER TABLE `customer_ship_tos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `customer_ship_tos_country_id_index` (`country_id`),
  ADD KEY `customer_ship_tos_state_id_index` (`state_id`),
  ADD KEY `customer_ship_tos_city_id_index` (`city_id`),
  ADD KEY `customer_ship_tos_ship_to_version_index` (`ship_to_version`);

--
-- Indexes for table `custom_company_details`
--
ALTER TABLE `custom_company_details`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `custom_invoices`
--
ALTER TABLE `custom_invoices`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `custom_invoice_details`
--
ALTER TABLE `custom_invoice_details`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `custom_mylor_bag_price_logs`
--
ALTER TABLE `custom_mylor_bag_price_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_imageid` (`imageid`),
  ADD KEY `idx_board_id` (`board_id`),
  ADD KEY `idx_created_at` (`created_at`);

--
-- Indexes for table `custom_quotes`
--
ALTER TABLE `custom_quotes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_status_order` (`status_order`),
  ADD KEY `idx_sale_representative_id` (`sale_representative_id`),
  ADD KEY `idx_customer_id` (`customer_id`),
  ADD KEY `idx_group_by_columns` (`id`,`status_order`);

--
-- Indexes for table `custom_quote_details`
--
ALTER TABLE `custom_quote_details`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_column_name` (`order_no`),
  ADD KEY `idx_us_customer_order_id` (`us_customer_order_id`);

--
-- Indexes for table `custom_quote_detail_finishings`
--
ALTER TABLE `custom_quote_detail_finishings`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `dashboard_data`
--
ALTER TABLE `dashboard_data`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `dashboard_tokens`
--
ALTER TABLE `dashboard_tokens`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `database_backups`
--
ALTER TABLE `database_backups`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `data_rows`
--
ALTER TABLE `data_rows`
  ADD PRIMARY KEY (`id`),
  ADD KEY `data_rows_data_type_id_foreign` (`data_type_id`);

--
-- Indexes for table `data_types`
--
ALTER TABLE `data_types`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `db_backup_logs`
--
ALTER TABLE `db_backup_logs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `delivered_orders`
--
ALTER TABLE `delivered_orders`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `designer_commission_targets`
--
ALTER TABLE `designer_commission_targets`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`);

--
-- Indexes for table `designer_pdf_logs`
--
ALTER TABLE `designer_pdf_logs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `designer_reports`
--
ALTER TABLE `designer_reports`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `design_Artificials`
--
ALTER TABLE `design_Artificials`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `dhl_fuel_subcharges`
--
ALTER TABLE `dhl_fuel_subcharges`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `dictionaries`
--
ALTER TABLE `dictionaries`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `die_boards`
--
ALTER TABLE `die_boards`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `die_products`
--
ALTER TABLE `die_products`
  ADD PRIMARY KEY (`id`),
  ADD KEY `die_products_die_board_id_index` (`die_board_id`),
  ADD KEY `die_products_product_id_index` (`product_id`);

--
-- Indexes for table `dispute_customers`
--
ALTER TABLE `dispute_customers`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `dlux_data_2025_01`
--
ALTER TABLE `dlux_data_2025_01`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `dlux_data_2025_02`
--
ALTER TABLE `dlux_data_2025_02`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `dlux_data_2025_03`
--
ALTER TABLE `dlux_data_2025_03`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `dlux_data_2025_04`
--
ALTER TABLE `dlux_data_2025_04`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `dlux_data_2025_05`
--
ALTER TABLE `dlux_data_2025_05`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `dlux_data_2025_06`
--
ALTER TABLE `dlux_data_2025_06`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `dlux_data_2025_07`
--
ALTER TABLE `dlux_data_2025_07`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `dlux_data_2025_08`
--
ALTER TABLE `dlux_data_2025_08`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `dlux_data_2025_09`
--
ALTER TABLE `dlux_data_2025_09`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `dlux_data_2025_10`
--
ALTER TABLE `dlux_data_2025_10`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `dlux_data_2025_11`
--
ALTER TABLE `dlux_data_2025_11`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `dlux_data_2025_12`
--
ALTER TABLE `dlux_data_2025_12`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `dlux_data_2026_01`
--
ALTER TABLE `dlux_data_2026_01`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `dlux_data_2026_02`
--
ALTER TABLE `dlux_data_2026_02`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `dlux_data_2026_03`
--
ALTER TABLE `dlux_data_2026_03`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `dlux_data_2026_04`
--
ALTER TABLE `dlux_data_2026_04`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `dlux_data_2026_05`
--
ALTER TABLE `dlux_data_2026_05`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `dlux_data_2026_06`
--
ALTER TABLE `dlux_data_2026_06`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `dlux_data_2026_07`
--
ALTER TABLE `dlux_data_2026_07`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `dlux_final_orders`
--
ALTER TABLE `dlux_final_orders`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `dqr_dynamic_qr_codes`
--
ALTER TABLE `dqr_dynamic_qr_codes`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `dulux_2025_01`
--
ALTER TABLE `dulux_2025_01`
  ADD PRIMARY KEY (`id`),
  ADD KEY `dulux_2025_01_po_index` (`po`),
  ADD KEY `dulux_2025_01_year_index` (`year`),
  ADD KEY `dulux_2025_01_month_index` (`month`);

--
-- Indexes for table `dulux_2025_02`
--
ALTER TABLE `dulux_2025_02`
  ADD PRIMARY KEY (`id`),
  ADD KEY `dulux_2025_02_po_index` (`po`),
  ADD KEY `dulux_2025_02_year_index` (`year`),
  ADD KEY `dulux_2025_02_month_index` (`month`);

--
-- Indexes for table `dulux_2025_03`
--
ALTER TABLE `dulux_2025_03`
  ADD PRIMARY KEY (`id`),
  ADD KEY `dulux_2025_03_po_index` (`po`),
  ADD KEY `dulux_2025_03_year_index` (`year`),
  ADD KEY `dulux_2025_03_month_index` (`month`);

--
-- Indexes for table `dulux_2025_04`
--
ALTER TABLE `dulux_2025_04`
  ADD PRIMARY KEY (`id`),
  ADD KEY `dulux_2025_04_po_index` (`po`),
  ADD KEY `dulux_2025_04_year_index` (`year`),
  ADD KEY `dulux_2025_04_month_index` (`month`);

--
-- Indexes for table `dulux_2025_05`
--
ALTER TABLE `dulux_2025_05`
  ADD PRIMARY KEY (`id`),
  ADD KEY `dulux_2025_05_po_index` (`po`),
  ADD KEY `dulux_2025_05_year_index` (`year`),
  ADD KEY `dulux_2025_05_month_index` (`month`);

--
-- Indexes for table `dulux_2025_06`
--
ALTER TABLE `dulux_2025_06`
  ADD PRIMARY KEY (`id`),
  ADD KEY `dulux_2025_06_po_index` (`po`),
  ADD KEY `dulux_2025_06_year_index` (`year`),
  ADD KEY `dulux_2025_06_month_index` (`month`);

--
-- Indexes for table `dulux_2025_07`
--
ALTER TABLE `dulux_2025_07`
  ADD PRIMARY KEY (`id`),
  ADD KEY `dulux_2025_07_po_index` (`po`),
  ADD KEY `dulux_2025_07_year_index` (`year`),
  ADD KEY `dulux_2025_07_month_index` (`month`);

--
-- Indexes for table `dulux_2025_08`
--
ALTER TABLE `dulux_2025_08`
  ADD PRIMARY KEY (`id`),
  ADD KEY `dulux_2025_08_po_index` (`po`),
  ADD KEY `dulux_2025_08_year_index` (`year`),
  ADD KEY `dulux_2025_08_month_index` (`month`);

--
-- Indexes for table `dulux_2025_09`
--
ALTER TABLE `dulux_2025_09`
  ADD PRIMARY KEY (`id`),
  ADD KEY `dulux_2025_09_po_index` (`po`),
  ADD KEY `dulux_2025_09_year_index` (`year`),
  ADD KEY `dulux_2025_09_month_index` (`month`);

--
-- Indexes for table `dulux_2025_10`
--
ALTER TABLE `dulux_2025_10`
  ADD PRIMARY KEY (`id`),
  ADD KEY `dulux_2025_10_po_index` (`po`),
  ADD KEY `dulux_2025_10_year_index` (`year`),
  ADD KEY `dulux_2025_10_month_index` (`month`);

--
-- Indexes for table `dulux_2025_11`
--
ALTER TABLE `dulux_2025_11`
  ADD PRIMARY KEY (`id`),
  ADD KEY `dulux_2025_11_po_index` (`po`),
  ADD KEY `dulux_2025_11_year_index` (`year`),
  ADD KEY `dulux_2025_11_month_index` (`month`);

--
-- Indexes for table `dulux_2025_12`
--
ALTER TABLE `dulux_2025_12`
  ADD PRIMARY KEY (`id`),
  ADD KEY `dulux_2025_12_po_index` (`po`),
  ADD KEY `dulux_2025_12_year_index` (`year`),
  ADD KEY `dulux_2025_12_month_index` (`month`);

--
-- Indexes for table `dulux_2026_01`
--
ALTER TABLE `dulux_2026_01`
  ADD PRIMARY KEY (`id`),
  ADD KEY `dulux_2026_01_po_index` (`po`),
  ADD KEY `dulux_2026_01_year_index` (`year`),
  ADD KEY `dulux_2026_01_month_index` (`month`);

--
-- Indexes for table `dulux_2026_02`
--
ALTER TABLE `dulux_2026_02`
  ADD PRIMARY KEY (`id`),
  ADD KEY `dulux_2026_02_po_index` (`po`),
  ADD KEY `dulux_2026_02_year_index` (`year`),
  ADD KEY `dulux_2026_02_month_index` (`month`);

--
-- Indexes for table `dulux_2026_03`
--
ALTER TABLE `dulux_2026_03`
  ADD PRIMARY KEY (`id`),
  ADD KEY `dulux_2026_03_po_index` (`po`),
  ADD KEY `dulux_2026_03_year_index` (`year`),
  ADD KEY `dulux_2026_03_month_index` (`month`);

--
-- Indexes for table `dulux_2026_04`
--
ALTER TABLE `dulux_2026_04`
  ADD PRIMARY KEY (`id`),
  ADD KEY `dulux_2026_04_po_index` (`po`),
  ADD KEY `dulux_2026_04_year_index` (`year`),
  ADD KEY `dulux_2026_04_month_index` (`month`);

--
-- Indexes for table `dulux_2026_05`
--
ALTER TABLE `dulux_2026_05`
  ADD PRIMARY KEY (`id`),
  ADD KEY `dulux_2026_05_po_index` (`po`),
  ADD KEY `dulux_2026_05_year_index` (`year`),
  ADD KEY `dulux_2026_05_month_index` (`month`);

--
-- Indexes for table `dulux_2026_06`
--
ALTER TABLE `dulux_2026_06`
  ADD PRIMARY KEY (`id`),
  ADD KEY `dulux_2026_06_po_index` (`po`),
  ADD KEY `dulux_2026_06_year_index` (`year`),
  ADD KEY `dulux_2026_06_month_index` (`month`);

--
-- Indexes for table `dulux_2026_07`
--
ALTER TABLE `dulux_2026_07`
  ADD PRIMARY KEY (`id`),
  ADD KEY `dulux_2026_07_po_index` (`po`),
  ADD KEY `dulux_2026_07_year_index` (`year`),
  ADD KEY `dulux_2026_07_month_index` (`month`);

--
-- Indexes for table `dulux_2026_08`
--
ALTER TABLE `dulux_2026_08`
  ADD PRIMARY KEY (`id`),
  ADD KEY `dulux_2026_08_po_index` (`po`),
  ADD KEY `dulux_2026_08_year_index` (`year`),
  ADD KEY `dulux_2026_08_month_index` (`month`);

--
-- Indexes for table `dulux_2026_09`
--
ALTER TABLE `dulux_2026_09`
  ADD PRIMARY KEY (`id`),
  ADD KEY `dulux_2026_09_po_index` (`po`),
  ADD KEY `dulux_2026_09_year_index` (`year`),
  ADD KEY `dulux_2026_09_month_index` (`month`);

--
-- Indexes for table `dulux_2026_10`
--
ALTER TABLE `dulux_2026_10`
  ADD PRIMARY KEY (`id`),
  ADD KEY `dulux_2026_10_po_index` (`po`),
  ADD KEY `dulux_2026_10_year_index` (`year`),
  ADD KEY `dulux_2026_10_month_index` (`month`);

--
-- Indexes for table `dulux_combines`
--
ALTER TABLE `dulux_combines`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `dulux_combines_po_unique` (`po`);

--
-- Indexes for table `dulux_po_splits`
--
ALTER TABLE `dulux_po_splits`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `dulux_po_splits_table_po_unique` (`table_name`,`original_po`),
  ADD KEY `dulux_po_splits_table_name_index` (`table_name`);

--
-- Indexes for table `dulux_row_verifications`
--
ALTER TABLE `dulux_row_verifications`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `dulux_row_verifications_unique` (`table_name`,`original_row_id`,`po`);

--
-- Indexes for table `dulux_running_meter_updates`
--
ALTER TABLE `dulux_running_meter_updates`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `dulux_running_meter_updates_table_name_original_po_unique` (`table_name`,`original_po`);

--
-- Indexes for table `duplicate_invoices`
--
ALTER TABLE `duplicate_invoices`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `dynamic_qr_codes`
--
ALTER TABLE `dynamic_qr_codes`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `emails`
--
ALTER TABLE `emails`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `email_contacts`
--
ALTER TABLE `email_contacts`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `email_users`
--
ALTER TABLE `email_users`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `employee_reports`
--
ALTER TABLE `employee_reports`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `erp_devices`
--
ALTER TABLE `erp_devices`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `erp_devices_device_uuid_unique` (`device_uuid`),
  ADD KEY `erp_devices_device_signature_index` (`device_signature`);

--
-- Indexes for table `erp_login_sessions`
--
ALTER TABLE `erp_login_sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `erp_login_sessions_user_id_status_index` (`user_id`,`status`),
  ADD KEY `erp_login_sessions_session_id_status_index` (`session_id`,`status`),
  ADD KEY `erp_login_sessions_user_id_index` (`user_id`),
  ADD KEY `erp_login_sessions_device_id_index` (`device_id`),
  ADD KEY `erp_login_sessions_session_id_index` (`session_id`),
  ADD KEY `erp_login_sessions_login_method_index` (`login_method`),
  ADD KEY `erp_login_sessions_login_at_index` (`login_at`),
  ADD KEY `erp_login_sessions_last_activity_at_index` (`last_activity_at`),
  ADD KEY `erp_login_sessions_status_index` (`status`);

--
-- Indexes for table `erp_reports`
--
ALTER TABLE `erp_reports`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `estimate_invoice_details_query`
--
ALTER TABLE `estimate_invoice_details_query`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_column_name` (`order_no`),
  ADD KEY `idx_us_customer_order_id` (`us_customer_order_id`);

--
-- Indexes for table `exhibitions`
--
ALTER TABLE `exhibitions`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `exhibition_csv_uploads`
--
ALTER TABLE `exhibition_csv_uploads`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `exhibition_details`
--
ALTER TABLE `exhibition_details`
  ADD PRIMARY KEY (`id`),
  ADD KEY `v_id` (`v_id`);

--
-- Indexes for table `exhibition_detail_statuses`
--
ALTER TABLE `exhibition_detail_statuses`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `exhibition_products`
--
ALTER TABLE `exhibition_products`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `exhibition_product_categories`
--
ALTER TABLE `exhibition_product_categories`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `exhibition_reports`
--
ALTER TABLE `exhibition_reports`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `exhibition_visitor_positions`
--
ALTER TABLE `exhibition_visitor_positions`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `expense_heads`
--
ALTER TABLE `expense_heads`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `facilities`
--
ALTER TABLE `facilities`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `facilities_code_unique` (`code`),
  ADD KEY `facilities_region_is_active_sort_order_index` (`region`,`is_active`,`sort_order`);

--
-- Indexes for table `facility_wise_orders`
--
ALTER TABLE `facility_wise_orders`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `failed_jobs`
--
ALTER TABLE `failed_jobs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `file_types`
--
ALTER TABLE `file_types`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `finishing_attributes`
--
ALTER TABLE `finishing_attributes`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `finishing_categories`
--
ALTER TABLE `finishing_categories`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `finishing_category_tags`
--
ALTER TABLE `finishing_category_tags`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `finishing_options`
--
ALTER TABLE `finishing_options`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `finishing_options1`
--
ALTER TABLE `finishing_options1`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `finishing_option_filetypes`
--
ALTER TABLE `finishing_option_filetypes`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `finishing_source_prices`
--
ALTER TABLE `finishing_source_prices`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `finishing_us_customer_order_details`
--
ALTER TABLE `finishing_us_customer_order_details`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `fix_charges`
--
ALTER TABLE `fix_charges`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `follow_up_quotes`
--
ALTER TABLE `follow_up_quotes`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `general_expenses`
--
ALTER TABLE `general_expenses`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `general_expense_details`
--
ALTER TABLE `general_expense_details`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `general_gate_passes`
--
ALTER TABLE `general_gate_passes`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `general_gate_passes_details`
--
ALTER TABLE `general_gate_passes_details`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `holidays`
--
ALTER TABLE `holidays`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `home_page_apps`
--
ALTER TABLE `home_page_apps`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `hp_indigo_pricings`
--
ALTER TABLE `hp_indigo_pricings`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `hrm_attendances`
--
ALTER TABLE `hrm_attendances`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `hrm_leave_applications`
--
ALTER TABLE `hrm_leave_applications`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `imp_urls`
--
ALTER TABLE `imp_urls`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `integration_oauth_accounts`
--
ALTER TABLE `integration_oauth_accounts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `integration_oauth_accounts_provider_unique` (`provider`);

--
-- Indexes for table `inventory_stock`
--
ALTER TABLE `inventory_stock`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `inventory_stock_mold_id_unique` (`mold_id`);

--
-- Indexes for table `inventory_transactions`
--
ALTER TABLE `inventory_transactions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `inventory_transactions_mold_id_foreign` (`mold_id`),
  ADD KEY `inventory_transactions_user_id_foreign` (`user_id`);

--
-- Indexes for table `invoices`
--
ALTER TABLE `invoices`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_inv_main` (`inv_type`,`status`,`superseded_at`,`date`,`id`),
  ADD KEY `idx_inv_customer` (`customer_id`,`inv_type`,`status`,`date`),
  ADD KEY `idx_inv_sale_rep` (`sale_rep`,`inv_type`,`status`,`date`),
  ADD KEY `idx_inv_po_num` (`po_num`,`inv_type`,`status`,`id`),
  ADD KEY `idx_inv_pending_odoo` (`inv_type`,`status`,`odoo_id`,`po_num`,`last_production_time`),
  ADD KEY `idx_inv_parent` (`p_id`);

--
-- Indexes for table `invoices_to_delete`
--
ALTER TABLE `invoices_to_delete`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `invoice_adjustments`
--
ALTER TABLE `invoice_adjustments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `invoice_adjustments_invoice_id_adjustment_type_index` (`invoice_id`,`adjustment_type`),
  ADD KEY `invoice_adjustments_invoice_id_index` (`invoice_id`),
  ADD KEY `invoice_adjustments_created_by_index` (`created_by`),
  ADD KEY `invoice_adjustments_approved_by_index` (`approved_by`);

--
-- Indexes for table `invoice_change_requests`
--
ALTER TABLE `invoice_change_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `invoice_change_requests_invoice_id_index` (`invoice_id`),
  ADD KEY `invoice_change_requests_status_created_at_index` (`status`,`created_at`);

--
-- Indexes for table `invoice_details`
--
ALTER TABLE `invoice_details`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_invoice_details_invoice_id` (`invoice_id`),
  ADD KEY `idx_invoice_details_id` (`id`),
  ADD KEY `idx_invoice_details_max_id` (`invoice_id`,`id`);

--
-- Indexes for table `invoice_discounts`
--
ALTER TABLE `invoice_discounts`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `invoice_layouts`
--
ALTER TABLE `invoice_layouts`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `invoice_payments`
--
ALTER TABLE `invoice_payments`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `invoice_payment_chases`
--
ALTER TABLE `invoice_payment_chases`
  ADD PRIMARY KEY (`id`),
  ADD KEY `invoice_payment_chases_invoice_id_index` (`invoice_id`),
  ADD KEY `invoice_payment_chases_order_id_index` (`order_id`),
  ADD KEY `invoice_payment_chases_sale_rep_id_index` (`sale_rep_id`),
  ADD KEY `invoice_payment_chases_status_index` (`status`),
  ADD KEY `invoice_payment_chases_next_ask_at_index` (`next_ask_at`);

--
-- Indexes for table `invoice_payment_chase_logs`
--
ALTER TABLE `invoice_payment_chase_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `invoice_payment_chase_logs_chase_id_index` (`chase_id`);

--
-- Indexes for table `invoice_payment_heads`
--
ALTER TABLE `invoice_payment_heads`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `invoice_placed_objects`
--
ALTER TABLE `invoice_placed_objects`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `invoice_plans`
--
ALTER TABLE `invoice_plans`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `invoice_reports`
--
ALTER TABLE `invoice_reports`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `invoice_weekly_pos`
--
ALTER TABLE `invoice_weekly_pos`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `invoice_weekly_pos_copy`
--
ALTER TABLE `invoice_weekly_pos_copy`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `invoice_weekly_po_details`
--
ALTER TABLE `invoice_weekly_po_details`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `invoice_weekly_po_details_copy`
--
ALTER TABLE `invoice_weekly_po_details_copy`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `inv_payment_links`
--
ALTER TABLE `inv_payment_links`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `jobcard_cost_calculators`
--
ALTER TABLE `jobcard_cost_calculators`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `jobs`
--
ALTER TABLE `jobs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `jobs_queue_index` (`queue`);

--
-- Indexes for table `job_orders`
--
ALTER TABLE `job_orders`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `label_price_api_logs`
--
ALTER TABLE `label_price_api_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `label_price_api_logs_user_id_index` (`user_id`),
  ADD KEY `label_price_api_logs_response_status_index` (`response_status`);

--
-- Indexes for table `label_types`
--
ALTER TABLE `label_types`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `lamitech_boards`
--
ALTER TABLE `lamitech_boards`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `lamitech_patterns`
--
ALTER TABLE `lamitech_patterns`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `lead_reports`
--
ALTER TABLE `lead_reports`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `leave_approvals`
--
ALTER TABLE `leave_approvals`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `live_chat_notifications`
--
ALTER TABLE `live_chat_notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `live_chat_notifications_chat_id_index` (`chat_id`),
  ADD KEY `live_chat_notifications_assigned_user_id_index` (`assigned_user_id`);

--
-- Indexes for table `locations`
--
ALTER TABLE `locations`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `location_wise_finishing_options`
--
ALTER TABLE `location_wise_finishing_options`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `location_wise_material_options`
--
ALTER TABLE `location_wise_material_options`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `login_as_users`
--
ALTER TABLE `login_as_users`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `logs`
--
ALTER TABLE `logs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `logs_pdfs`
--
ALTER TABLE `logs_pdfs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_logs_pdfs_pdf_id` (`pdf_id`),
  ADD KEY `idx_logs_pdf_revesion` (`pdf_id`),
  ADD KEY `idx_logs_pdfs_id` (`id`),
  ADD KEY `idx_logs_pdfs_max_id` (`pdf_id`,`id`);

--
-- Indexes for table `machines`
--
ALTER TABLE `machines`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `material_layers`
--
ALTER TABLE `material_layers`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `material_selection_reports`
--
ALTER TABLE `material_selection_reports`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `menus`
--
ALTER TABLE `menus`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `menu_items`
--
ALTER TABLE `menu_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `menu_items_menu_id_foreign` (`menu_id`);

--
-- Indexes for table `merge_invoices`
--
ALTER TABLE `merge_invoices`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `migrations`
--
ALTER TABLE `migrations`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `molds`
--
ALTER TABLE `molds`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `motivational_quotes`
--
ALTER TABLE `motivational_quotes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `department` (`department`),
  ADD KEY `day` (`day`);

--
-- Indexes for table `mylar_bag_production_combinations`
--
ALTER TABLE `mylar_bag_production_combinations`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `mylar_bag_production_combination_details`
--
ALTER TABLE `mylar_bag_production_combination_details`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `mylar_labour_times`
--
ALTER TABLE `mylar_labour_times`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `mylar_share_click_logs`
--
ALTER TABLE `mylar_share_click_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `mylar_share_click_logs_query_id_detail_id_index` (`query_id`,`detail_id`),
  ADD KEY `mylar_share_click_logs_user_id_created_at_index` (`user_id`,`created_at`);

--
-- Indexes for table `mylar_sheet_for_pricings`
--
ALTER TABLE `mylar_sheet_for_pricings`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `mylor_bags_combinations`
--
ALTER TABLE `mylor_bags_combinations`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `mylor_plans`
--
ALTER TABLE `mylor_plans`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `mylor_plan_layouts`
--
ALTER TABLE `mylor_plan_layouts`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `mylor_plan_layout_details`
--
ALTER TABLE `mylor_plan_layout_details`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `mylor_ranges`
--
ALTER TABLE `mylor_ranges`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `my_active_users`
--
ALTER TABLE `my_active_users`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `nfc_cards`
--
ALTER TABLE `nfc_cards`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `notes`
--
ALTER TABLE `notes`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `oauth_access_tokens`
--
ALTER TABLE `oauth_access_tokens`
  ADD PRIMARY KEY (`id`),
  ADD KEY `oauth_access_tokens_user_id_index` (`user_id`);

--
-- Indexes for table `oauth_auth_codes`
--
ALTER TABLE `oauth_auth_codes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `oauth_auth_codes_user_id_index` (`user_id`);

--
-- Indexes for table `oauth_clients`
--
ALTER TABLE `oauth_clients`
  ADD PRIMARY KEY (`id`),
  ADD KEY `oauth_clients_user_id_index` (`user_id`);

--
-- Indexes for table `oauth_personal_access_clients`
--
ALTER TABLE `oauth_personal_access_clients`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `oauth_refresh_tokens`
--
ALTER TABLE `oauth_refresh_tokens`
  ADD PRIMARY KEY (`id`),
  ADD KEY `oauth_refresh_tokens_access_token_id_index` (`access_token_id`);

--
-- Indexes for table `odfl_tokens`
--
ALTER TABLE `odfl_tokens`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `odoo_modules`
--
ALTER TABLE `odoo_modules`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `order_prices`
--
ALTER TABLE `order_prices`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `order_print247`
--
ALTER TABLE `order_print247`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `order_qr_codes`
--
ALTER TABLE `order_qr_codes`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `order_shipment_addresses`
--
ALTER TABLE `order_shipment_addresses`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `order_shipment_addresses_unique` (`order_id`,`shipment_id`),
  ADD KEY `order_shipment_addresses_order_id_index` (`order_id`),
  ADD KEY `order_shipment_addresses_shipment_id_index` (`shipment_id`);

--
-- Indexes for table `order_sku_names`
--
ALTER TABLE `order_sku_names`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `order_status_logs`
--
ALTER TABLE `order_status_logs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `order_status_productions`
--
ALTER TABLE `order_status_productions`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `packing_lists_cartons`
--
ALTER TABLE `packing_lists_cartons`
  ADD PRIMARY KEY (`id`),
  ADD KEY `packing_lists_cartons_list_id_idx` (`packing_list_id`);

--
-- Indexes for table `packing_list_approval`
--
ALTER TABLE `packing_list_approval`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `pages`
--
ALTER TABLE `pages`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `partner_api_keys`
--
ALTER TABLE `partner_api_keys`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `partner_api_keys_api_key_unique` (`api_key`);

--
-- Indexes for table `payment_chases`
--
ALTER TABLE `payment_chases`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `payment_refunds`
--
ALTER TABLE `payment_refunds`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `payment_terms`
--
ALTER TABLE `payment_terms`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `payment_transactions`
--
ALTER TABLE `payment_transactions`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `pdfs`
--
ALTER TABLE `pdfs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `idx_serial` (`serial`),
  ADD UNIQUE KEY `unique_cad_no` (`cad_no`),
  ADD UNIQUE KEY `pdfs_cad_no_unique` (`cad_no`),
  ADD KEY `idx_pdfs_status_design_type` (`status`,`design_type`),
  ADD KEY `idx_pdfs_customer_id` (`customer_id`),
  ADD KEY `idx_pdfs_user_id` (`user_id`),
  ADD KEY `idx_customer_id` (`customer_id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_designer_name` (`designer_name`),
  ADD KEY `idx_invoice_id` (`invoice_id`),
  ADD KEY `idx_pdfs_design_type_status` (`design_type`,`status`),
  ADD KEY `idx_pdfs_group_by` (`design_type`,`status`);

--
-- Indexes for table `pdf_activity_logs`
--
ALTER TABLE `pdf_activity_logs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `pdf_finishing_options`
--
ALTER TABLE `pdf_finishing_options`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `pending_address`
--
ALTER TABLE `pending_address`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `pending_approvals`
--
ALTER TABLE `pending_approvals`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_status_module` (`status`,`module`),
  ADD KEY `idx_module_moduleid` (`module`,`module_id`),
  ADD KEY `pending_approvals_approver_user_id_index` (`approver_user_id`);

--
-- Indexes for table `pending_designs`
--
ALTER TABLE `pending_designs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_pdfs_customer_id` (`customer_id`),
  ADD KEY `idx_pdfs_user_id` (`user_id`),
  ADD KEY `idx_designer_name` (`designer_name`);

--
-- Indexes for table `pending_dielines`
--
ALTER TABLE `pending_dielines`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `pending_for_approval`
--
ALTER TABLE `pending_for_approval`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `pending_for_clearances`
--
ALTER TABLE `pending_for_clearances`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `pending_for_dispaches`
--
ALTER TABLE `pending_for_dispaches`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `pending_invoices`
--
ALTER TABLE `pending_invoices`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `pending_leads`
--
ALTER TABLE `pending_leads`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `pending_requests`
--
ALTER TABLE `pending_requests`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `pending_us_orders`
--
ALTER TABLE `pending_us_orders`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `pending_verification_nfcs`
--
ALTER TABLE `pending_verification_nfcs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `permissions`
--
ALTER TABLE `permissions`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `permission_role`
--
ALTER TABLE `permission_role`
  ADD PRIMARY KEY (`permission_id`,`role_id`),
  ADD KEY `permission_role_role_id_foreign` (`role_id`);

--
-- Indexes for table `per_sku_charges`
--
ALTER TABLE `per_sku_charges`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `portal_complete_orders`
--
ALTER TABLE `portal_complete_orders`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `posts`
--
ALTER TABLE `posts`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `premium_on_usa_prices`
--
ALTER TABLE `premium_on_usa_prices`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `premium_prices`
--
ALTER TABLE `premium_prices`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `presses`
--
ALTER TABLE `presses`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `press_sizes`
--
ALTER TABLE `press_sizes`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `printing_click_links`
--
ALTER TABLE `printing_click_links`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `printing_click_links_target_job_id_unique` (`target_job_id`),
  ADD KEY `printing_click_links_source_job_id_index` (`source_job_id`);

--
-- Indexes for table `printing_dies`
--
ALTER TABLE `printing_dies`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `printing_labour_times`
--
ALTER TABLE `printing_labour_times`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `printing_types`
--
ALTER TABLE `printing_types`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `processing_orders`
--
ALTER TABLE `processing_orders`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `processing_versions`
--
ALTER TABLE `processing_versions`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `productions`
--
ALTER TABLE `productions`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `production_approvals`
--
ALTER TABLE `production_approvals`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `production_flow_synchronization`
--
ALTER TABLE `production_flow_synchronization`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `product_machine_wise_prices`
--
ALTER TABLE `product_machine_wise_prices`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `projects`
--
ALTER TABLE `projects`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `project_calculations`
--
ALTER TABLE `project_calculations`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `qc_reverse_logs`
--
ALTER TABLE `qc_reverse_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_group_by_columns` (`id`);

--
-- Indexes for table `query_account`
--
ALTER TABLE `query_account`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `query_attributes`
--
ALTER TABLE `query_attributes`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `query_attribute_options`
--
ALTER TABLE `query_attribute_options`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `query_cads`
--
ALTER TABLE `query_cads`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `query_calculation_reports`
--
ALTER TABLE `query_calculation_reports`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `query_chats`
--
ALTER TABLE `query_chats`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `query_details`
--
ALTER TABLE `query_details`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_us_customer_order_id` (`us_customer_order_id`);

--
-- Indexes for table `query_detail_attachments`
--
ALTER TABLE `query_detail_attachments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `query_detail_attachments_query_detail_id_index` (`query_detail_id`),
  ADD KEY `query_detail_attachments_draft_token_index` (`draft_token`);

--
-- Indexes for table `query_detail_finishings`
--
ALTER TABLE `query_detail_finishings`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `query_directions`
--
ALTER TABLE `query_directions`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `query_finishes_data`
--
ALTER TABLE `query_finishes_data`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `query_plans`
--
ALTER TABLE `query_plans`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `query_prices`
--
ALTER TABLE `query_prices`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `query_reports`
--
ALTER TABLE `query_reports`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `query_report_alls`
--
ALTER TABLE `query_report_alls`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `query_shipments`
--
ALTER TABLE `query_shipments`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `query_shipment_costs`
--
ALTER TABLE `query_shipment_costs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `query_tags`
--
ALTER TABLE `query_tags`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `quote_change_requests`
--
ALTER TABLE `quote_change_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `quote_change_requests_query_id_status_index` (`query_id`,`status`);

--
-- Indexes for table `quote_reports`
--
ALTER TABLE `quote_reports`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `quote_tags`
--
ALTER TABLE `quote_tags`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `quote_versions`
--
ALTER TABLE `quote_versions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_us_customer_order_id` (`us_customer_order_id`),
  ADD KEY `idx_customer_id` (`customer_id`),
  ADD KEY `idx_query_detail_id` (`query_detail_id`),
  ADD KEY `idx_customer_query_detail` (`customer_id`,`query_detail_id`),
  ADD KEY `idx_area` (`area`),
  ADD KEY `idx_dimensions_1dp` (`dimensions_1dp`),
  ADD KEY `idx_image` (`image`),
  ADD KEY `idx_image_dimensions_1dp` (`image`,`dimensions_1dp`),
  ADD KEY `idx_image_area` (`image`,`area`);

--
-- Indexes for table `rate_logs`
--
ALTER TABLE `rate_logs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `rate_reports`
--
ALTER TABLE `rate_reports`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `realtime_pricings`
--
ALTER TABLE `realtime_pricings`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `real_time_uppings`
--
ALTER TABLE `real_time_uppings`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `real_time_upping_caches`
--
ALTER TABLE `real_time_upping_caches`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `real_time_upping_caches_payload_hash_unique` (`payload_hash`);

--
-- Indexes for table `referrals`
--
ALTER TABLE `referrals`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `referral_banks`
--
ALTER TABLE `referral_banks`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `referral_commission_logs`
--
ALTER TABLE `referral_commission_logs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `referral_payout_requests`
--
ALTER TABLE `referral_payout_requests`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `referral_transactions`
--
ALTER TABLE `referral_transactions`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `refund_types`
--
ALTER TABLE `refund_types`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `regular_offset_pricings`
--
ALTER TABLE `regular_offset_pricings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `press_size_id` (`press_size_id`);

--
-- Indexes for table `report_mylors`
--
ALTER TABLE `report_mylors`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `reprint_order_reports`
--
ALTER TABLE `reprint_order_reports`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `request_change_shipments`
--
ALTER TABLE `request_change_shipments`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `rfq_reports`
--
ALTER TABLE `rfq_reports`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `sale_rep_quotes`
--
ALTER TABLE `sale_rep_quotes`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `sample_requests`
--
ALTER TABLE `sample_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sample_requests_customer_id_index` (`customer_id`),
  ADD KEY `sample_requests_cad_id_index` (`cad_id`),
  ADD KEY `sample_requests_status_index` (`status`);

--
-- Indexes for table `sessions`
--
ALTER TABLE `sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sessions_user_id_index` (`user_id`),
  ADD KEY `sessions_last_activity_index` (`last_activity`),
  ADD KEY `sessions_active_index` (`active`);

--
-- Indexes for table `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `shipment_tags`
--
ALTER TABLE `shipment_tags`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `shipment_ups_costs`
--
ALTER TABLE `shipment_ups_costs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `shipping_labels`
--
ALTER TABLE `shipping_labels`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `sku_names`
--
ALTER TABLE `sku_names`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ComponentName` (`ComponentName`);

--
-- Indexes for table `sku_packing_list_details`
--
ALTER TABLE `sku_packing_list_details`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `sliting_labour_times`
--
ALTER TABLE `sliting_labour_times`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `spell_checkers`
--
ALTER TABLE `spell_checkers`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `states`
--
ALTER TABLE `states`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `statuses`
--
ALTER TABLE `statuses`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `subscriptions`
--
ALTER TABLE `subscriptions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `subscriptions_user_id_stripe_status_index` (`user_id`,`stripe_status`);

--
-- Indexes for table `subscription_items`
--
ALTER TABLE `subscription_items`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `subscription_items_subscription_id_stripe_plan_unique` (`subscription_id`,`stripe_plan`),
  ADD KEY `subscription_items_stripe_id_index` (`stripe_id`);

--
-- Indexes for table `support_tickets`
--
ALTER TABLE `support_tickets`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `support_tickets_ticket_no_unique` (`ticket_no`),
  ADD KEY `support_tickets_status_index` (`status`),
  ADD KEY `support_tickets_creator_id_index` (`creator_id`);

--
-- Indexes for table `support_ticket_activity_logs`
--
ALTER TABLE `support_ticket_activity_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `support_ticket_activity_logs_ticket_id_index` (`ticket_id`),
  ADD KEY `support_ticket_activity_logs_actor_id_index` (`actor_id`);

--
-- Indexes for table `support_ticket_assignments`
--
ALTER TABLE `support_ticket_assignments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `support_ticket_assignments_ticket_id_status_index` (`ticket_id`,`status`),
  ADD KEY `support_ticket_assignments_ticket_id_index` (`ticket_id`),
  ADD KEY `support_ticket_assignments_assignee_id_index` (`assignee_id`),
  ADD KEY `support_ticket_assignments_assigner_id_index` (`assigner_id`),
  ADD KEY `support_ticket_assignments_status_index` (`status`);

--
-- Indexes for table `support_ticket_attachments`
--
ALTER TABLE `support_ticket_attachments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `support_ticket_attachments_ticket_id_index` (`ticket_id`),
  ADD KEY `support_ticket_attachments_comment_id_index` (`comment_id`),
  ADD KEY `support_ticket_attachments_uploaded_by_id_index` (`uploaded_by_id`);

--
-- Indexes for table `support_ticket_comments`
--
ALTER TABLE `support_ticket_comments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `support_ticket_comments_ticket_id_index` (`ticket_id`),
  ADD KEY `support_ticket_comments_author_id_index` (`author_id`);

--
-- Indexes for table `tags`
--
ALTER TABLE `tags`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `test`
--
ALTER TABLE `test`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `teststripes`
--
ALTER TABLE `teststripes`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `test_tables`
--
ALTER TABLE `test_tables`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `translations`
--
ALTER TABLE `translations`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `turnaround_times`
--
ALTER TABLE `turnaround_times`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `twilio_backup_tables`
--
ALTER TABLE `twilio_backup_tables`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `twilio_call2023`
--
ALTER TABLE `twilio_call2023`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_conversation_id` (`conversation_id`),
  ADD KEY `idx_date` (`date`),
  ADD KEY `idx_contact_id` (`contact_id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_customer_number` (`customer_number`),
  ADD KEY `idx_portal_number` (`portal_number`);

--
-- Indexes for table `twilio_call2024`
--
ALTER TABLE `twilio_call2024`
  ADD PRIMARY KEY (`id`),
  ADD KEY `twilio_call2024_date_index` (`date`),
  ADD KEY `twilio_call2024_conversation_id_index` (`conversation_id`);

--
-- Indexes for table `twilio_calls`
--
ALTER TABLE `twilio_calls`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `twilio_call_logs`
--
ALTER TABLE `twilio_call_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_call_id` (`call_id`),
  ADD KEY `idx_direction` (`direction`),
  ADD KEY `idx_date` (`date`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_contact_id` (`contact_id`),
  ADD KEY `idx_conversation_id` (`conversation_id`);

--
-- Indexes for table `twilio_call_reviews`
--
ALTER TABLE `twilio_call_reviews`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `twilio_chat2023`
--
ALTER TABLE `twilio_chat2023`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_conversation_id` (`conversation_id`),
  ADD KEY `idx_date` (`date`);

--
-- Indexes for table `twilio_chat2024`
--
ALTER TABLE `twilio_chat2024`
  ADD PRIMARY KEY (`id`),
  ADD KEY `twilio_chat2024_conversation_id_index` (`conversation_id`),
  ADD KEY `twilio_chat2024_date_index` (`date`);

--
-- Indexes for table `twilio_contacts`
--
ALTER TABLE `twilio_contacts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_customer_id` (`customer_id`),
  ADD KEY `idx_number` (`number`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_is_whatsapp` (`is_whatsapp`),
  ADD KEY `idx_active` (`active`);

--
-- Indexes for table `twilio_conversations`
--
ALTER TABLE `twilio_conversations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_contact_id` (`contact_id`),
  ADD KEY `idx_portal_number` (`portal_number`),
  ADD KEY `idx_customer_number` (`customer_number`);

--
-- Indexes for table `twilio_cron_jobs`
--
ALTER TABLE `twilio_cron_jobs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `twilio_messages_logs`
--
ALTER TABLE `twilio_messages_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_conversation_id` (`conversation_id`),
  ADD KEY `idx_direction` (`direction`),
  ADD KEY `idx_date` (`date`),
  ADD KEY `idx_sid` (`sid`);

--
-- Indexes for table `twilio_twimil_apps`
--
ALTER TABLE `twilio_twimil_apps`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `twilio_whatsapp2023`
--
ALTER TABLE `twilio_whatsapp2023`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_conversation_id` (`conversation_id`),
  ADD KEY `idx_date` (`date`);

--
-- Indexes for table `twilio_whatsapp2024`
--
ALTER TABLE `twilio_whatsapp2024`
  ADD PRIMARY KEY (`id`),
  ADD KEY `twilio_whatsapp2024_conversation_id_index` (`conversation_id`),
  ADD KEY `twilio_whatsapp2024_date_index` (`date`);

--
-- Indexes for table `twilio_whatsapp_conversations`
--
ALTER TABLE `twilio_whatsapp_conversations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_contact_id` (`contact_id`),
  ADD KEY `idx_portal_number` (`portal_number`),
  ADD KEY `idx_customer_number` (`customer_number`);

--
-- Indexes for table `twilio_whatsapp_messages_logs`
--
ALTER TABLE `twilio_whatsapp_messages_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_conversation_id` (`conversation_id`),
  ADD KEY `idx_date` (`date`),
  ADD KEY `idx_direction` (`direction`),
  ADD KEY `idx_status` (`status`);

--
-- Indexes for table `ups_fuel_subcharges`
--
ALTER TABLE `ups_fuel_subcharges`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `ups_shipment_costs`
--
ALTER TABLE `ups_shipment_costs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `ups_shipment_services`
--
ALTER TABLE `ups_shipment_services`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `users_biotech_employee_id_unique` (`biotech_employee_id`),
  ADD KEY `users_role_id_foreign` (`role_id`),
  ADD KEY `users_stripe_id_index` (`stripe_id`);

--
-- Indexes for table `user_assigns`
--
ALTER TABLE `user_assigns`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `user_ecom_role_periods`
--
ALTER TABLE `user_ecom_role_periods`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_ecom_role_periods_user_id_index` (`user_id`),
  ADD KEY `user_ecom_role_periods_started_at_index` (`started_at`),
  ADD KEY `user_ecom_role_periods_ended_at_index` (`ended_at`),
  ADD KEY `user_ecom_role_periods_user_id_ended_at_index` (`user_id`,`ended_at`),
  ADD KEY `user_ecom_role_periods_started_at_ended_at_index` (`started_at`,`ended_at`);

--
-- Indexes for table `user_logs`
--
ALTER TABLE `user_logs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `user_reports`
--
ALTER TABLE `user_reports`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `user_roles`
--
ALTER TABLE `user_roles`
  ADD PRIMARY KEY (`user_id`,`role_id`),
  ADD KEY `user_roles_role_id_foreign` (`role_id`);

--
-- Indexes for table `user_session_fcm_tokens`
--
ALTER TABLE `user_session_fcm_tokens`
  ADD PRIMARY KEY (`id`),
  ADD KEY `users_sessions_fcm_tokens_user_id_index` (`user_id`),
  ADD KEY `users_sessions_fcm_tokens_session_id_index` (`session_id`);

--
-- Indexes for table `user_users`
--
ALTER TABLE `user_users`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `us_cities`
--
ALTER TABLE `us_cities`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `us_customers`
--
ALTER TABLE `us_customers`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `us_customer_account_payment_status_detail`
--
ALTER TABLE `us_customer_account_payment_status_detail`
  ADD PRIMARY KEY (`id`),
  ADD KEY `customer_id` (`customer_id`);

--
-- Indexes for table `us_customer_invoice`
--
ALTER TABLE `us_customer_invoice`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `us_customer_invoice_details`
--
ALTER TABLE `us_customer_invoice_details`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `us_customer_order`
--
ALTER TABLE `us_customer_order`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `ref_order_id` (`ref_order_id`),
  ADD KEY `idx_us_customer_order_invoice_detail_id` (`invoice_detail_id`),
  ADD KEY `idx_type` (`type`),
  ADD KEY `idx_new_status` (`new_status`),
  ADD KEY `idx_shipping_id` (`shipping_id`),
  ADD KEY `idx_type_status_date` (`type`,`new_status`,`job_date`),
  ADD KEY `idx_customer_type_status_date` (`customer_id`,`type`,`new_status`,`job_date`),
  ADD KEY `idx_sale_type_status_date` (`sale_rep`,`type`,`new_status`,`job_date`),
  ADD KEY `idx_ref_type_status` (`ref_order_id`,`type`,`new_status`),
  ADD KEY `idx_image_type_status` (`image`,`type`,`new_status`),
  ADD KEY `idx_ship_status` (`type`,`new_status`,`ship_status`,`job_date`),
  ADD KEY `idx_hold_status` (`type`,`new_status`,`on_hold`,`ship_status`,`job_date`),
  ADD KEY `idx_odoo_ship` (`type`,`new_status`,`ship_status`,`odoo_id_new`,`job_date`),
  ADD KEY `idx_production_ship` (`type`,`new_status`,`ship_status`,`production_not_ship`,`job_date`),
  ADD KEY `idx_country_shipment` (`type`,`new_status`,`country`,`shipment_status`,`job_date`),
  ADD KEY `idx_invoice_detail` (`invoice_detail_id`),
  ADD KEY `idx_parent_order` (`inv_no`,`new_status`);

--
-- Indexes for table `us_customer_order_details`
--
ALTER TABLE `us_customer_order_details`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `us_customer_order_finishs`
--
ALTER TABLE `us_customer_order_finishs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `us_customer_order_img`
--
ALTER TABLE `us_customer_order_img`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `us_customer_order_img_finishing_options`
--
ALTER TABLE `us_customer_order_img_finishing_options`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `us_customer_order_latests`
--
ALTER TABLE `us_customer_order_latests`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `ref_order_id` (`ref_order_id`),
  ADD KEY `idx_status_order` (`status_order`),
  ADD KEY `idx_sale_representative_id` (`sale_representative_id`),
  ADD KEY `idx_customer_id` (`customer_id`),
  ADD KEY `idx_group_by_columns` (`id`,`status_order`),
  ADD KEY `idx_quote_date` (`quote_date`),
  ADD KEY `us_customer_order_latests_lead_source_index` (`lead_source`);

--
-- Indexes for table `us_customer_order_latest_details`
--
ALTER TABLE `us_customer_order_latest_details`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_column_name` (`order_no`),
  ADD KEY `idx_us_customer_order_id` (`us_customer_order_id`),
  ADD KEY `us_customer_order_latest_details_linked_query_detail_id_index` (`linked_query_detail_id`);

--
-- Indexes for table `us_customer_order_latest_detail_finishings`
--
ALTER TABLE `us_customer_order_latest_detail_finishings`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `us_customer_order_packing_lists`
--
ALTER TABLE `us_customer_order_packing_lists`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `us_customer_order_packing_lists_unique` (`us_customer_order_id`,`packing_list_id`),
  ADD KEY `us_customer_order_packing_lists_packing_list_id_index` (`packing_list_id`),
  ADD KEY `us_customer_order_packing_lists_us_customer_order_id_index` (`us_customer_order_id`);

--
-- Indexes for table `us_customer_quotations`
--
ALTER TABLE `us_customer_quotations`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `us_customer_quotations_details`
--
ALTER TABLE `us_customer_quotations_details`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `us_cus_order_detail_job_processes`
--
ALTER TABLE `us_cus_order_detail_job_processes`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `us_estimate_invoice`
--
ALTER TABLE `us_estimate_invoice`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `us_estimate_invoice_details`
--
ALTER TABLE `us_estimate_invoice_details`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `us_estimate_invoice_finishings`
--
ALTER TABLE `us_estimate_invoice_finishings`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `us_exhibitions`
--
ALTER TABLE `us_exhibitions`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `us_exhibition_leads`
--
ALTER TABLE `us_exhibition_leads`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `us_materials`
--
ALTER TABLE `us_materials`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `us_orders`
--
ALTER TABLE `us_orders`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `us_order_materials`
--
ALTER TABLE `us_order_materials`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `us_order_packing_lists`
--
ALTER TABLE `us_order_packing_lists`
  ADD PRIMARY KEY (`id`),
  ADD KEY `us_opl_date_country_idx` (`date`,`country_type`),
  ADD KEY `us_opl_customer_id_idx` (`customer_id`),
  ADD KEY `us_opl_parent_id_idx` (`parent_id`);

--
-- Indexes for table `us_order_packing_list_details`
--
ALTER TABLE `us_order_packing_list_details`
  ADD PRIMARY KEY (`id`),
  ADD KEY `us_opl_details_list_id_idx` (`us_packing_list_id`);

--
-- Indexes for table `us_order_packing_list_orders`
--
ALTER TABLE `us_order_packing_list_orders`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `us_packing_lists`
--
ALTER TABLE `us_packing_lists`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `us_packing_list_details`
--
ALTER TABLE `us_packing_list_details`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `us_querys`
--
ALTER TABLE `us_querys`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `us_query_to_quotation`
--
ALTER TABLE `us_query_to_quotation`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `us_query_to_quotation_details`
--
ALTER TABLE `us_query_to_quotation_details`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `us_shipment_tracking`
--
ALTER TABLE `us_shipment_tracking`
  ADD PRIMARY KEY (`id`),
  ADD KEY `us_shipment_tracking_packing_id_idx` (`packing_id`);

--
-- Indexes for table `us_shipment_tracking_packing_lists`
--
ALTER TABLE `us_shipment_tracking_packing_lists`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `ustpl_tracking_packing_unique` (`us_shipment_tracking_id`,`packing_list_id`),
  ADD KEY `ustpl_packing_list_id_index` (`packing_list_id`),
  ADD KEY `ustpl_tracking_id_index` (`us_shipment_tracking_id`);

--
-- Indexes for table `us_shipment_transit_check`
--
ALTER TABLE `us_shipment_transit_check`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `uv_drip_off_pricings`
--
ALTER TABLE `uv_drip_off_pricings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `press_size_id` (`press_size_id`);

--
-- Indexes for table `uv_printing_pricings`
--
ALTER TABLE `uv_printing_pricings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `press_size_id` (`press_size_id`);

--
-- Indexes for table `vendors`
--
ALTER TABLE `vendors`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `vendor_invoices`
--
ALTER TABLE `vendor_invoices`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `vendor_pos`
--
ALTER TABLE `vendor_pos`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `vendor_po_details`
--
ALTER TABLE `vendor_po_details`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `vendor_products`
--
ALTER TABLE `vendor_products`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `vendor_statuses`
--
ALTER TABLE `vendor_statuses`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `vendor_tags`
--
ALTER TABLE `vendor_tags`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `verifies`
--
ALTER TABLE `verifies`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `website_invoices`
--
ALTER TABLE `website_invoices`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `website_queries`
--
ALTER TABLE `website_queries`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `whatsapi_numbers`
--
ALTER TABLE `whatsapi_numbers`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `whatsapp_api_messages`
--
ALTER TABLE `whatsapp_api_messages`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `whatsapp_chat_logs`
--
ALTER TABLE `whatsapp_chat_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `whatsapp_chat_logs_direction_index` (`direction`),
  ADD KEY `whatsapp_chat_logs_phone_index` (`phone`),
  ADD KEY `whatsapp_chat_logs_message_id_index` (`message_id`),
  ADD KEY `whatsapp_chat_logs_created_at_index` (`created_at`);

--
-- Indexes for table `whatsapp_contacts`
--
ALTER TABLE `whatsapp_contacts`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `whatsapp_groups`
--
ALTER TABLE `whatsapp_groups`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `whatsapp_group_details`
--
ALTER TABLE `whatsapp_group_details`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `whatsapp_request_schedulings`
--
ALTER TABLE `whatsapp_request_schedulings`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `whatsapp_settings`
--
ALTER TABLE `whatsapp_settings`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `white_list_ips`
--
ALTER TABLE `white_list_ips`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `work_order_chases`
--
ALTER TABLE `work_order_chases`
  ADD PRIMARY KEY (`id`),
  ADD KEY `work_order_chases_order_id_index` (`order_id`),
  ADD KEY `work_order_chases_product_kind_index` (`product_kind`),
  ADD KEY `work_order_chases_status_index` (`status`),
  ADD KEY `work_order_chases_next_ask_at_index` (`next_ask_at`);

--
-- Indexes for table `work_order_chase_logs`
--
ALTER TABLE `work_order_chase_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `work_order_chase_logs_chase_id_index` (`chase_id`);

--
-- Indexes for table `world_cities`
--
ALTER TABLE `world_cities`
  ADD PRIMARY KEY (`id`),
  ADD KEY `cities_country_id_index` (`country_id`),
  ADD KEY `cities_state_id_index` (`state_id`),
  ADD KEY `cities_country_id_state_id_index` (`country_id`,`state_id`),
  ADD KEY `cities_country_id_name_index` (`country_id`,`name`);

--
-- Indexes for table `world_countries`
--
ALTER TABLE `world_countries`
  ADD PRIMARY KEY (`id`),
  ADD KEY `country_iso2_index` (`iso2`),
  ADD KEY `country_iso3_index` (`iso3`),
  ADD KEY `country_region_index` (`region`);

--
-- Indexes for table `world_states`
--
ALTER TABLE `world_states`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ship_states_country_id_index` (`country_id`),
  ADD KEY `ship_states_country_id_name_index` (`country_id`,`name`);

--
-- Indexes for table `xml_algorithms`
--
ALTER TABLE `xml_algorithms`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `xml_layouts`
--
ALTER TABLE `xml_layouts`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `xml_machines`
--
ALTER TABLE `xml_machines`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `xml_placed_objects`
--
ALTER TABLE `xml_placed_objects`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `xml_plans`
--
ALTER TABLE `xml_plans`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `zoho_lead_sources`
--
ALTER TABLE `zoho_lead_sources`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_sequence_number` (`sequence_number`),
  ADD KEY `idx_type` (`type`);

--
-- Indexes for table `zoho_scopes`
--
ALTER TABLE `zoho_scopes`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `zoho_sign_client_profiles`
--
ALTER TABLE `zoho_sign_client_profiles`
  ADD PRIMARY KEY (`id`),
  ADD KEY `zoho_sign_client_profiles_is_active_index` (`is_active`);

--
-- Indexes for table `zoho_sign_settings`
--
ALTER TABLE `zoho_sign_settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `zoho_sign_settings_key_unique` (`key`);

--
-- Indexes for table `zoho_sign_webhook_events`
--
ALTER TABLE `zoho_sign_webhook_events`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `zoho_sign_webhook_events_event_key_unique` (`event_key`),
  ADD KEY `zoho_sign_webhook_events_provider_request_id_index` (`provider_request_id`);

--
-- Indexes for table `zoho_tokens`
--
ALTER TABLE `zoho_tokens`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `zoho_webhooks`
--
ALTER TABLE `zoho_webhooks`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `accounts`
--
ALTER TABLE `accounts`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `activity_logs`
--
ALTER TABLE `activity_logs`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `additional_charges`
--
ALTER TABLE `additional_charges`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `additional_tags_quote`
--
ALTER TABLE `additional_tags_quote`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `admin_settings`
--
ALTER TABLE `admin_settings`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `ai_groups`
--
ALTER TABLE `ai_groups`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `all_apps`
--
ALTER TABLE `all_apps`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `all_exhibitions`
--
ALTER TABLE `all_exhibitions`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `api_tokens`
--
ALTER TABLE `api_tokens`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `approve_customer_orders`
--
ALTER TABLE `approve_customer_orders`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `area_reports`
--
ALTER TABLE `area_reports`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `artwork_approvals`
--
ALTER TABLE `artwork_approvals`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `artwork_request_logs`
--
ALTER TABLE `artwork_request_logs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `artwork_signature_agreements`
--
ALTER TABLE `artwork_signature_agreements`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `assign_users`
--
ALTER TABLE `assign_users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `attribute_options`
--
ALTER TABLE `attribute_options`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `audits`
--
ALTER TABLE `audits`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `audit_backups`
--
ALTER TABLE `audit_backups`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `banks`
--
ALTER TABLE `banks`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `base_prices`
--
ALTER TABLE `base_prices`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `base_prices_old`
--
ALTER TABLE `base_prices_old`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `base_price_parents`
--
ALTER TABLE `base_price_parents`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `biotech_base_prices`
--
ALTER TABLE `biotech_base_prices`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `biotech_board_pattern_finishes_syncs`
--
ALTER TABLE `biotech_board_pattern_finishes_syncs`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `biotech_sync_employees`
--
ALTER TABLE `biotech_sync_employees`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `box_details`
--
ALTER TABLE `box_details`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `box_sizes`
--
ALTER TABLE `box_sizes`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `business_companies`
--
ALTER TABLE `business_companies`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `cad_parents`
--
ALTER TABLE `cad_parents`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `calculate_mylors`
--
ALTER TABLE `calculate_mylors`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `calendar_holidays`
--
ALTER TABLE `calendar_holidays`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `changing_invoices`
--
ALTER TABLE `changing_invoices`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `chat_app_device_tokens`
--
ALTER TABLE `chat_app_device_tokens`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `chat_mylar_costs`
--
ALTER TABLE `chat_mylar_costs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `check_processing_requires`
--
ALTER TABLE `check_processing_requires`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `china_ai_unit_cost_api_logs`
--
ALTER TABLE `china_ai_unit_cost_api_logs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `china_cost_calculator_logs`
--
ALTER TABLE `china_cost_calculator_logs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `chinese_layers`
--
ALTER TABLE `chinese_layers`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `chinese_layer_details`
--
ALTER TABLE `chinese_layer_details`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `chinese_part_numbers`
--
ALTER TABLE `chinese_part_numbers`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `clear_image_base_prices`
--
ALTER TABLE `clear_image_base_prices`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `clear_image_boards`
--
ALTER TABLE `clear_image_boards`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `clear_image_cost_calculators`
--
ALTER TABLE `clear_image_cost_calculators`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `cliq_users`
--
ALTER TABLE `cliq_users`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `colorwing_pouch_labour_times`
--
ALTER TABLE `colorwing_pouch_labour_times`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `color_wing_products_synchronizations`
--
ALTER TABLE `color_wing_products_synchronizations`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `combinations`
--
ALTER TABLE `combinations`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `combination_details`
--
ALTER TABLE `combination_details`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `combination_detail_items`
--
ALTER TABLE `combination_detail_items`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `combination_orders`
--
ALTER TABLE `combination_orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `combination_process_activities`
--
ALTER TABLE `combination_process_activities`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `combination_process_logs`
--
ALTER TABLE `combination_process_logs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `combination_sub_processes`
--
ALTER TABLE `combination_sub_processes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `comments`
--
ALTER TABLE `comments`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `commercial_orders`
--
ALTER TABLE `commercial_orders`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `commercial_orders_ignor_ids`
--
ALTER TABLE `commercial_orders_ignor_ids`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `commercial_order_categories`
--
ALTER TABLE `commercial_order_categories`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `commercial_order_details`
--
ALTER TABLE `commercial_order_details`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `commercial_order_products`
--
ALTER TABLE `commercial_order_products`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `commercial_order_tokens`
--
ALTER TABLE `commercial_order_tokens`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `commodities`
--
ALTER TABLE `commodities`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `company_details`
--
ALTER TABLE `company_details`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `complete_invoices`
--
ALTER TABLE `complete_invoices`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `complete_orders`
--
ALTER TABLE `complete_orders`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `contacts`
--
ALTER TABLE `contacts`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `contact_infos`
--
ALTER TABLE `contact_infos`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `country`
--
ALTER TABLE `country`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `country_currencies`
--
ALTER TABLE `country_currencies`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `country_sources`
--
ALTER TABLE `country_sources`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `country_sources_xml_machine`
--
ALTER TABLE `country_sources_xml_machine`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `crm_representatives`
--
ALTER TABLE `crm_representatives`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `currency`
--
ALTER TABLE `currency`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `customers`
--
ALTER TABLE `customers`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `customer_360_ai_analysis`
--
ALTER TABLE `customer_360_ai_analysis`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `customer_aging_reports`
--
ALTER TABLE `customer_aging_reports`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `customer_bd_edit_grants`
--
ALTER TABLE `customer_bd_edit_grants`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `customer_conversion_round_robin`
--
ALTER TABLE `customer_conversion_round_robin`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `customer_ledgers`
--
ALTER TABLE `customer_ledgers`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `customer_orders`
--
ALTER TABLE `customer_orders`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `customer_owner_transfers`
--
ALTER TABLE `customer_owner_transfers`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `customer_payment_methods`
--
ALTER TABLE `customer_payment_methods`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `customer_products`
--
ALTER TABLE `customer_products`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `customer_reports`
--
ALTER TABLE `customer_reports`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `customer_report_cache`
--
ALTER TABLE `customer_report_cache`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `customer_ship_tos`
--
ALTER TABLE `customer_ship_tos`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `custom_company_details`
--
ALTER TABLE `custom_company_details`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `custom_invoices`
--
ALTER TABLE `custom_invoices`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `custom_invoice_details`
--
ALTER TABLE `custom_invoice_details`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `custom_mylor_bag_price_logs`
--
ALTER TABLE `custom_mylor_bag_price_logs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `custom_quotes`
--
ALTER TABLE `custom_quotes`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `custom_quote_details`
--
ALTER TABLE `custom_quote_details`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `custom_quote_detail_finishings`
--
ALTER TABLE `custom_quote_detail_finishings`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `dashboard_data`
--
ALTER TABLE `dashboard_data`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `dashboard_tokens`
--
ALTER TABLE `dashboard_tokens`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `database_backups`
--
ALTER TABLE `database_backups`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `data_rows`
--
ALTER TABLE `data_rows`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `data_types`
--
ALTER TABLE `data_types`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `db_backup_logs`
--
ALTER TABLE `db_backup_logs`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `delivered_orders`
--
ALTER TABLE `delivered_orders`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `designer_commission_targets`
--
ALTER TABLE `designer_commission_targets`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `designer_pdf_logs`
--
ALTER TABLE `designer_pdf_logs`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `designer_reports`
--
ALTER TABLE `designer_reports`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `design_Artificials`
--
ALTER TABLE `design_Artificials`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `dhl_fuel_subcharges`
--
ALTER TABLE `dhl_fuel_subcharges`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `dictionaries`
--
ALTER TABLE `dictionaries`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `die_boards`
--
ALTER TABLE `die_boards`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `die_products`
--
ALTER TABLE `die_products`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `dispute_customers`
--
ALTER TABLE `dispute_customers`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `dlux_data_2025_01`
--
ALTER TABLE `dlux_data_2025_01`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `dlux_data_2025_02`
--
ALTER TABLE `dlux_data_2025_02`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `dlux_data_2025_03`
--
ALTER TABLE `dlux_data_2025_03`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `dlux_data_2025_04`
--
ALTER TABLE `dlux_data_2025_04`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `dlux_data_2025_05`
--
ALTER TABLE `dlux_data_2025_05`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `dlux_data_2025_06`
--
ALTER TABLE `dlux_data_2025_06`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `dlux_data_2025_07`
--
ALTER TABLE `dlux_data_2025_07`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `dlux_data_2025_08`
--
ALTER TABLE `dlux_data_2025_08`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `dlux_data_2025_09`
--
ALTER TABLE `dlux_data_2025_09`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `dlux_data_2025_10`
--
ALTER TABLE `dlux_data_2025_10`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `dlux_data_2025_11`
--
ALTER TABLE `dlux_data_2025_11`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `dlux_data_2025_12`
--
ALTER TABLE `dlux_data_2025_12`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `dlux_data_2026_01`
--
ALTER TABLE `dlux_data_2026_01`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `dlux_data_2026_02`
--
ALTER TABLE `dlux_data_2026_02`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `dlux_data_2026_03`
--
ALTER TABLE `dlux_data_2026_03`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `dlux_data_2026_04`
--
ALTER TABLE `dlux_data_2026_04`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `dlux_data_2026_05`
--
ALTER TABLE `dlux_data_2026_05`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `dlux_data_2026_06`
--
ALTER TABLE `dlux_data_2026_06`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `dlux_data_2026_07`
--
ALTER TABLE `dlux_data_2026_07`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `dlux_final_orders`
--
ALTER TABLE `dlux_final_orders`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `dqr_dynamic_qr_codes`
--
ALTER TABLE `dqr_dynamic_qr_codes`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `dulux_2025_01`
--
ALTER TABLE `dulux_2025_01`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `dulux_2025_02`
--
ALTER TABLE `dulux_2025_02`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `dulux_2025_03`
--
ALTER TABLE `dulux_2025_03`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `dulux_2025_04`
--
ALTER TABLE `dulux_2025_04`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `dulux_2025_05`
--
ALTER TABLE `dulux_2025_05`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `dulux_2025_06`
--
ALTER TABLE `dulux_2025_06`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `dulux_2025_07`
--
ALTER TABLE `dulux_2025_07`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `dulux_2025_08`
--
ALTER TABLE `dulux_2025_08`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `dulux_2025_09`
--
ALTER TABLE `dulux_2025_09`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `dulux_2025_10`
--
ALTER TABLE `dulux_2025_10`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `dulux_2025_11`
--
ALTER TABLE `dulux_2025_11`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `dulux_2025_12`
--
ALTER TABLE `dulux_2025_12`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `dulux_2026_01`
--
ALTER TABLE `dulux_2026_01`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `dulux_2026_02`
--
ALTER TABLE `dulux_2026_02`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `dulux_2026_03`
--
ALTER TABLE `dulux_2026_03`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `dulux_2026_04`
--
ALTER TABLE `dulux_2026_04`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `dulux_2026_05`
--
ALTER TABLE `dulux_2026_05`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `dulux_2026_06`
--
ALTER TABLE `dulux_2026_06`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `dulux_2026_07`
--
ALTER TABLE `dulux_2026_07`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `dulux_2026_08`
--
ALTER TABLE `dulux_2026_08`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `dulux_2026_09`
--
ALTER TABLE `dulux_2026_09`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `dulux_2026_10`
--
ALTER TABLE `dulux_2026_10`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `dulux_combines`
--
ALTER TABLE `dulux_combines`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `dulux_po_splits`
--
ALTER TABLE `dulux_po_splits`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `dulux_row_verifications`
--
ALTER TABLE `dulux_row_verifications`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `dulux_running_meter_updates`
--
ALTER TABLE `dulux_running_meter_updates`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `duplicate_invoices`
--
ALTER TABLE `duplicate_invoices`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `dynamic_qr_codes`
--
ALTER TABLE `dynamic_qr_codes`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `emails`
--
ALTER TABLE `emails`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `email_contacts`
--
ALTER TABLE `email_contacts`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `email_users`
--
ALTER TABLE `email_users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `employee_reports`
--
ALTER TABLE `employee_reports`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `erp_devices`
--
ALTER TABLE `erp_devices`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `erp_login_sessions`
--
ALTER TABLE `erp_login_sessions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `erp_reports`
--
ALTER TABLE `erp_reports`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `estimate_invoice_details_query`
--
ALTER TABLE `estimate_invoice_details_query`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `exhibitions`
--
ALTER TABLE `exhibitions`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `exhibition_csv_uploads`
--
ALTER TABLE `exhibition_csv_uploads`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `exhibition_details`
--
ALTER TABLE `exhibition_details`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `exhibition_detail_statuses`
--
ALTER TABLE `exhibition_detail_statuses`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `exhibition_products`
--
ALTER TABLE `exhibition_products`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `exhibition_product_categories`
--
ALTER TABLE `exhibition_product_categories`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `exhibition_reports`
--
ALTER TABLE `exhibition_reports`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `exhibition_visitor_positions`
--
ALTER TABLE `exhibition_visitor_positions`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `expense_heads`
--
ALTER TABLE `expense_heads`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `facilities`
--
ALTER TABLE `facilities`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `facility_wise_orders`
--
ALTER TABLE `facility_wise_orders`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `failed_jobs`
--
ALTER TABLE `failed_jobs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `file_types`
--
ALTER TABLE `file_types`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `finishing_attributes`
--
ALTER TABLE `finishing_attributes`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `finishing_categories`
--
ALTER TABLE `finishing_categories`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `finishing_category_tags`
--
ALTER TABLE `finishing_category_tags`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `finishing_options`
--
ALTER TABLE `finishing_options`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `finishing_options1`
--
ALTER TABLE `finishing_options1`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `finishing_option_filetypes`
--
ALTER TABLE `finishing_option_filetypes`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `finishing_source_prices`
--
ALTER TABLE `finishing_source_prices`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `finishing_us_customer_order_details`
--
ALTER TABLE `finishing_us_customer_order_details`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `fix_charges`
--
ALTER TABLE `fix_charges`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `follow_up_quotes`
--
ALTER TABLE `follow_up_quotes`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `general_expenses`
--
ALTER TABLE `general_expenses`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `general_expense_details`
--
ALTER TABLE `general_expense_details`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `general_gate_passes`
--
ALTER TABLE `general_gate_passes`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `general_gate_passes_details`
--
ALTER TABLE `general_gate_passes_details`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `holidays`
--
ALTER TABLE `holidays`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `home_page_apps`
--
ALTER TABLE `home_page_apps`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `hp_indigo_pricings`
--
ALTER TABLE `hp_indigo_pricings`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `hrm_attendances`
--
ALTER TABLE `hrm_attendances`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `hrm_leave_applications`
--
ALTER TABLE `hrm_leave_applications`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `imp_urls`
--
ALTER TABLE `imp_urls`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `integration_oauth_accounts`
--
ALTER TABLE `integration_oauth_accounts`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `inventory_stock`
--
ALTER TABLE `inventory_stock`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `inventory_transactions`
--
ALTER TABLE `inventory_transactions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `invoices`
--
ALTER TABLE `invoices`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `invoices_to_delete`
--
ALTER TABLE `invoices_to_delete`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `invoice_adjustments`
--
ALTER TABLE `invoice_adjustments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `invoice_change_requests`
--
ALTER TABLE `invoice_change_requests`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `invoice_details`
--
ALTER TABLE `invoice_details`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `invoice_discounts`
--
ALTER TABLE `invoice_discounts`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `invoice_layouts`
--
ALTER TABLE `invoice_layouts`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `invoice_payments`
--
ALTER TABLE `invoice_payments`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `invoice_payment_chases`
--
ALTER TABLE `invoice_payment_chases`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `invoice_payment_chase_logs`
--
ALTER TABLE `invoice_payment_chase_logs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `invoice_payment_heads`
--
ALTER TABLE `invoice_payment_heads`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `invoice_placed_objects`
--
ALTER TABLE `invoice_placed_objects`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `invoice_plans`
--
ALTER TABLE `invoice_plans`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `invoice_reports`
--
ALTER TABLE `invoice_reports`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `invoice_weekly_pos`
--
ALTER TABLE `invoice_weekly_pos`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `invoice_weekly_pos_copy`
--
ALTER TABLE `invoice_weekly_pos_copy`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `invoice_weekly_po_details`
--
ALTER TABLE `invoice_weekly_po_details`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `invoice_weekly_po_details_copy`
--
ALTER TABLE `invoice_weekly_po_details_copy`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `inv_payment_links`
--
ALTER TABLE `inv_payment_links`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `jobcard_cost_calculators`
--
ALTER TABLE `jobcard_cost_calculators`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `jobs`
--
ALTER TABLE `jobs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `job_orders`
--
ALTER TABLE `job_orders`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `label_price_api_logs`
--
ALTER TABLE `label_price_api_logs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `label_types`
--
ALTER TABLE `label_types`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `lamitech_boards`
--
ALTER TABLE `lamitech_boards`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `lamitech_patterns`
--
ALTER TABLE `lamitech_patterns`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `lead_reports`
--
ALTER TABLE `lead_reports`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `leave_approvals`
--
ALTER TABLE `leave_approvals`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `live_chat_notifications`
--
ALTER TABLE `live_chat_notifications`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `locations`
--
ALTER TABLE `locations`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `location_wise_finishing_options`
--
ALTER TABLE `location_wise_finishing_options`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `location_wise_material_options`
--
ALTER TABLE `location_wise_material_options`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `login_as_users`
--
ALTER TABLE `login_as_users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `logs`
--
ALTER TABLE `logs`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `logs_pdfs`
--
ALTER TABLE `logs_pdfs`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `machines`
--
ALTER TABLE `machines`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `material_layers`
--
ALTER TABLE `material_layers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `material_selection_reports`
--
ALTER TABLE `material_selection_reports`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `menus`
--
ALTER TABLE `menus`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `menu_items`
--
ALTER TABLE `menu_items`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `merge_invoices`
--
ALTER TABLE `merge_invoices`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `migrations`
--
ALTER TABLE `migrations`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `molds`
--
ALTER TABLE `molds`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `motivational_quotes`
--
ALTER TABLE `motivational_quotes`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `mylar_bag_production_combinations`
--
ALTER TABLE `mylar_bag_production_combinations`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `mylar_bag_production_combination_details`
--
ALTER TABLE `mylar_bag_production_combination_details`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `mylar_labour_times`
--
ALTER TABLE `mylar_labour_times`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `mylar_share_click_logs`
--
ALTER TABLE `mylar_share_click_logs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `mylar_sheet_for_pricings`
--
ALTER TABLE `mylar_sheet_for_pricings`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `mylor_bags_combinations`
--
ALTER TABLE `mylor_bags_combinations`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `mylor_plans`
--
ALTER TABLE `mylor_plans`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `mylor_plan_layouts`
--
ALTER TABLE `mylor_plan_layouts`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `mylor_plan_layout_details`
--
ALTER TABLE `mylor_plan_layout_details`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `mylor_ranges`
--
ALTER TABLE `mylor_ranges`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `my_active_users`
--
ALTER TABLE `my_active_users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `nfc_cards`
--
ALTER TABLE `nfc_cards`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `notes`
--
ALTER TABLE `notes`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `oauth_clients`
--
ALTER TABLE `oauth_clients`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `oauth_personal_access_clients`
--
ALTER TABLE `oauth_personal_access_clients`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `odfl_tokens`
--
ALTER TABLE `odfl_tokens`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `odoo_modules`
--
ALTER TABLE `odoo_modules`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `order_prices`
--
ALTER TABLE `order_prices`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `order_print247`
--
ALTER TABLE `order_print247`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `order_qr_codes`
--
ALTER TABLE `order_qr_codes`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `order_shipment_addresses`
--
ALTER TABLE `order_shipment_addresses`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `order_sku_names`
--
ALTER TABLE `order_sku_names`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `order_status_logs`
--
ALTER TABLE `order_status_logs`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `order_status_productions`
--
ALTER TABLE `order_status_productions`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `packing_lists_cartons`
--
ALTER TABLE `packing_lists_cartons`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `packing_list_approval`
--
ALTER TABLE `packing_list_approval`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pages`
--
ALTER TABLE `pages`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `partner_api_keys`
--
ALTER TABLE `partner_api_keys`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `payment_chases`
--
ALTER TABLE `payment_chases`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `payment_refunds`
--
ALTER TABLE `payment_refunds`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `payment_terms`
--
ALTER TABLE `payment_terms`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `payment_transactions`
--
ALTER TABLE `payment_transactions`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pdfs`
--
ALTER TABLE `pdfs`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pdf_activity_logs`
--
ALTER TABLE `pdf_activity_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pdf_finishing_options`
--
ALTER TABLE `pdf_finishing_options`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pending_address`
--
ALTER TABLE `pending_address`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pending_approvals`
--
ALTER TABLE `pending_approvals`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pending_designs`
--
ALTER TABLE `pending_designs`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pending_dielines`
--
ALTER TABLE `pending_dielines`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pending_for_approval`
--
ALTER TABLE `pending_for_approval`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pending_for_clearances`
--
ALTER TABLE `pending_for_clearances`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pending_for_dispaches`
--
ALTER TABLE `pending_for_dispaches`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pending_invoices`
--
ALTER TABLE `pending_invoices`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pending_leads`
--
ALTER TABLE `pending_leads`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pending_requests`
--
ALTER TABLE `pending_requests`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pending_us_orders`
--
ALTER TABLE `pending_us_orders`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pending_verification_nfcs`
--
ALTER TABLE `pending_verification_nfcs`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `permissions`
--
ALTER TABLE `permissions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `per_sku_charges`
--
ALTER TABLE `per_sku_charges`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `portal_complete_orders`
--
ALTER TABLE `portal_complete_orders`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `posts`
--
ALTER TABLE `posts`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `premium_on_usa_prices`
--
ALTER TABLE `premium_on_usa_prices`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `premium_prices`
--
ALTER TABLE `premium_prices`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `presses`
--
ALTER TABLE `presses`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `press_sizes`
--
ALTER TABLE `press_sizes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `printing_click_links`
--
ALTER TABLE `printing_click_links`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `printing_dies`
--
ALTER TABLE `printing_dies`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `printing_labour_times`
--
ALTER TABLE `printing_labour_times`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `printing_types`
--
ALTER TABLE `printing_types`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `processing_orders`
--
ALTER TABLE `processing_orders`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `processing_versions`
--
ALTER TABLE `processing_versions`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `productions`
--
ALTER TABLE `productions`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `production_approvals`
--
ALTER TABLE `production_approvals`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `production_flow_synchronization`
--
ALTER TABLE `production_flow_synchronization`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `product_machine_wise_prices`
--
ALTER TABLE `product_machine_wise_prices`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `projects`
--
ALTER TABLE `projects`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `project_calculations`
--
ALTER TABLE `project_calculations`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `qc_reverse_logs`
--
ALTER TABLE `qc_reverse_logs`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `query_account`
--
ALTER TABLE `query_account`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `query_attributes`
--
ALTER TABLE `query_attributes`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `query_attribute_options`
--
ALTER TABLE `query_attribute_options`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `query_cads`
--
ALTER TABLE `query_cads`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `query_calculation_reports`
--
ALTER TABLE `query_calculation_reports`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `query_chats`
--
ALTER TABLE `query_chats`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `query_details`
--
ALTER TABLE `query_details`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `query_detail_attachments`
--
ALTER TABLE `query_detail_attachments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `query_detail_finishings`
--
ALTER TABLE `query_detail_finishings`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `query_directions`
--
ALTER TABLE `query_directions`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `query_finishes_data`
--
ALTER TABLE `query_finishes_data`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `query_plans`
--
ALTER TABLE `query_plans`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `query_prices`
--
ALTER TABLE `query_prices`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `query_reports`
--
ALTER TABLE `query_reports`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `query_report_alls`
--
ALTER TABLE `query_report_alls`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `query_shipments`
--
ALTER TABLE `query_shipments`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `query_shipment_costs`
--
ALTER TABLE `query_shipment_costs`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `query_tags`
--
ALTER TABLE `query_tags`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `quote_change_requests`
--
ALTER TABLE `quote_change_requests`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `quote_reports`
--
ALTER TABLE `quote_reports`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `quote_tags`
--
ALTER TABLE `quote_tags`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `quote_versions`
--
ALTER TABLE `quote_versions`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `rate_logs`
--
ALTER TABLE `rate_logs`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `rate_reports`
--
ALTER TABLE `rate_reports`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `realtime_pricings`
--
ALTER TABLE `realtime_pricings`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `real_time_uppings`
--
ALTER TABLE `real_time_uppings`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `real_time_upping_caches`
--
ALTER TABLE `real_time_upping_caches`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `referrals`
--
ALTER TABLE `referrals`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `referral_banks`
--
ALTER TABLE `referral_banks`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `referral_commission_logs`
--
ALTER TABLE `referral_commission_logs`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `referral_payout_requests`
--
ALTER TABLE `referral_payout_requests`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `referral_transactions`
--
ALTER TABLE `referral_transactions`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `refund_types`
--
ALTER TABLE `refund_types`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `regular_offset_pricings`
--
ALTER TABLE `regular_offset_pricings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `report_mylors`
--
ALTER TABLE `report_mylors`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `reprint_order_reports`
--
ALTER TABLE `reprint_order_reports`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `request_change_shipments`
--
ALTER TABLE `request_change_shipments`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `rfq_reports`
--
ALTER TABLE `rfq_reports`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `roles`
--
ALTER TABLE `roles`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `sale_rep_quotes`
--
ALTER TABLE `sale_rep_quotes`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `sample_requests`
--
ALTER TABLE `sample_requests`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `settings`
--
ALTER TABLE `settings`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `shipment_tags`
--
ALTER TABLE `shipment_tags`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `shipment_ups_costs`
--
ALTER TABLE `shipment_ups_costs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `shipping_labels`
--
ALTER TABLE `shipping_labels`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `sku_names`
--
ALTER TABLE `sku_names`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `sku_packing_list_details`
--
ALTER TABLE `sku_packing_list_details`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `sliting_labour_times`
--
ALTER TABLE `sliting_labour_times`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `spell_checkers`
--
ALTER TABLE `spell_checkers`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `states`
--
ALTER TABLE `states`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `statuses`
--
ALTER TABLE `statuses`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `subscriptions`
--
ALTER TABLE `subscriptions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `subscription_items`
--
ALTER TABLE `subscription_items`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `support_tickets`
--
ALTER TABLE `support_tickets`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `support_ticket_activity_logs`
--
ALTER TABLE `support_ticket_activity_logs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `support_ticket_assignments`
--
ALTER TABLE `support_ticket_assignments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `support_ticket_attachments`
--
ALTER TABLE `support_ticket_attachments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `support_ticket_comments`
--
ALTER TABLE `support_ticket_comments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `tags`
--
ALTER TABLE `tags`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `test`
--
ALTER TABLE `test`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `teststripes`
--
ALTER TABLE `teststripes`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `test_tables`
--
ALTER TABLE `test_tables`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `translations`
--
ALTER TABLE `translations`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `turnaround_times`
--
ALTER TABLE `turnaround_times`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `twilio_backup_tables`
--
ALTER TABLE `twilio_backup_tables`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `twilio_call2023`
--
ALTER TABLE `twilio_call2023`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `twilio_call2024`
--
ALTER TABLE `twilio_call2024`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `twilio_calls`
--
ALTER TABLE `twilio_calls`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `twilio_call_logs`
--
ALTER TABLE `twilio_call_logs`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `twilio_call_reviews`
--
ALTER TABLE `twilio_call_reviews`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `twilio_chat2023`
--
ALTER TABLE `twilio_chat2023`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `twilio_chat2024`
--
ALTER TABLE `twilio_chat2024`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `twilio_contacts`
--
ALTER TABLE `twilio_contacts`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `twilio_conversations`
--
ALTER TABLE `twilio_conversations`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `twilio_cron_jobs`
--
ALTER TABLE `twilio_cron_jobs`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `twilio_messages_logs`
--
ALTER TABLE `twilio_messages_logs`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `twilio_twimil_apps`
--
ALTER TABLE `twilio_twimil_apps`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `twilio_whatsapp2023`
--
ALTER TABLE `twilio_whatsapp2023`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `twilio_whatsapp2024`
--
ALTER TABLE `twilio_whatsapp2024`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `twilio_whatsapp_conversations`
--
ALTER TABLE `twilio_whatsapp_conversations`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `twilio_whatsapp_messages_logs`
--
ALTER TABLE `twilio_whatsapp_messages_logs`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `ups_fuel_subcharges`
--
ALTER TABLE `ups_fuel_subcharges`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `ups_shipment_costs`
--
ALTER TABLE `ups_shipment_costs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `ups_shipment_services`
--
ALTER TABLE `ups_shipment_services`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `user_assigns`
--
ALTER TABLE `user_assigns`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `user_ecom_role_periods`
--
ALTER TABLE `user_ecom_role_periods`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `user_logs`
--
ALTER TABLE `user_logs`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `user_reports`
--
ALTER TABLE `user_reports`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `user_session_fcm_tokens`
--
ALTER TABLE `user_session_fcm_tokens`
  MODIFY `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `user_users`
--
ALTER TABLE `user_users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `us_cities`
--
ALTER TABLE `us_cities`
  MODIFY `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `us_customers`
--
ALTER TABLE `us_customers`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `us_customer_account_payment_status_detail`
--
ALTER TABLE `us_customer_account_payment_status_detail`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `us_customer_invoice`
--
ALTER TABLE `us_customer_invoice`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `us_customer_invoice_details`
--
ALTER TABLE `us_customer_invoice_details`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `us_customer_order`
--
ALTER TABLE `us_customer_order`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `us_customer_order_details`
--
ALTER TABLE `us_customer_order_details`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `us_customer_order_finishs`
--
ALTER TABLE `us_customer_order_finishs`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `us_customer_order_img`
--
ALTER TABLE `us_customer_order_img`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `us_customer_order_img_finishing_options`
--
ALTER TABLE `us_customer_order_img_finishing_options`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `us_customer_order_latests`
--
ALTER TABLE `us_customer_order_latests`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `us_customer_order_latest_details`
--
ALTER TABLE `us_customer_order_latest_details`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `us_customer_order_latest_detail_finishings`
--
ALTER TABLE `us_customer_order_latest_detail_finishings`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `us_customer_order_packing_lists`
--
ALTER TABLE `us_customer_order_packing_lists`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `us_customer_quotations`
--
ALTER TABLE `us_customer_quotations`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `us_customer_quotations_details`
--
ALTER TABLE `us_customer_quotations_details`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `us_cus_order_detail_job_processes`
--
ALTER TABLE `us_cus_order_detail_job_processes`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `us_estimate_invoice`
--
ALTER TABLE `us_estimate_invoice`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `us_estimate_invoice_details`
--
ALTER TABLE `us_estimate_invoice_details`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `us_estimate_invoice_finishings`
--
ALTER TABLE `us_estimate_invoice_finishings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `us_exhibitions`
--
ALTER TABLE `us_exhibitions`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `us_exhibition_leads`
--
ALTER TABLE `us_exhibition_leads`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `us_materials`
--
ALTER TABLE `us_materials`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `us_orders`
--
ALTER TABLE `us_orders`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `us_order_materials`
--
ALTER TABLE `us_order_materials`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `us_order_packing_lists`
--
ALTER TABLE `us_order_packing_lists`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `us_order_packing_list_details`
--
ALTER TABLE `us_order_packing_list_details`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `us_order_packing_list_orders`
--
ALTER TABLE `us_order_packing_list_orders`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `us_packing_lists`
--
ALTER TABLE `us_packing_lists`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `us_packing_list_details`
--
ALTER TABLE `us_packing_list_details`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `us_querys`
--
ALTER TABLE `us_querys`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `us_query_to_quotation`
--
ALTER TABLE `us_query_to_quotation`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `us_query_to_quotation_details`
--
ALTER TABLE `us_query_to_quotation_details`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `us_shipment_tracking`
--
ALTER TABLE `us_shipment_tracking`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `us_shipment_tracking_packing_lists`
--
ALTER TABLE `us_shipment_tracking_packing_lists`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `us_shipment_transit_check`
--
ALTER TABLE `us_shipment_transit_check`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `uv_drip_off_pricings`
--
ALTER TABLE `uv_drip_off_pricings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `uv_printing_pricings`
--
ALTER TABLE `uv_printing_pricings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `vendors`
--
ALTER TABLE `vendors`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `vendor_invoices`
--
ALTER TABLE `vendor_invoices`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `vendor_pos`
--
ALTER TABLE `vendor_pos`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `vendor_po_details`
--
ALTER TABLE `vendor_po_details`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `vendor_products`
--
ALTER TABLE `vendor_products`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `vendor_statuses`
--
ALTER TABLE `vendor_statuses`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `vendor_tags`
--
ALTER TABLE `vendor_tags`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `verifies`
--
ALTER TABLE `verifies`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `website_invoices`
--
ALTER TABLE `website_invoices`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `website_queries`
--
ALTER TABLE `website_queries`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `whatsapi_numbers`
--
ALTER TABLE `whatsapi_numbers`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `whatsapp_api_messages`
--
ALTER TABLE `whatsapp_api_messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `whatsapp_chat_logs`
--
ALTER TABLE `whatsapp_chat_logs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `whatsapp_contacts`
--
ALTER TABLE `whatsapp_contacts`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `whatsapp_groups`
--
ALTER TABLE `whatsapp_groups`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `whatsapp_group_details`
--
ALTER TABLE `whatsapp_group_details`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `whatsapp_request_schedulings`
--
ALTER TABLE `whatsapp_request_schedulings`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `whatsapp_settings`
--
ALTER TABLE `whatsapp_settings`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `white_list_ips`
--
ALTER TABLE `white_list_ips`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `work_order_chases`
--
ALTER TABLE `work_order_chases`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `work_order_chase_logs`
--
ALTER TABLE `work_order_chase_logs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `world_countries`
--
ALTER TABLE `world_countries`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `xml_algorithms`
--
ALTER TABLE `xml_algorithms`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `xml_layouts`
--
ALTER TABLE `xml_layouts`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `xml_machines`
--
ALTER TABLE `xml_machines`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `xml_placed_objects`
--
ALTER TABLE `xml_placed_objects`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `xml_plans`
--
ALTER TABLE `xml_plans`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `zoho_scopes`
--
ALTER TABLE `zoho_scopes`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `zoho_sign_client_profiles`
--
ALTER TABLE `zoho_sign_client_profiles`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `zoho_sign_settings`
--
ALTER TABLE `zoho_sign_settings`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `zoho_sign_webhook_events`
--
ALTER TABLE `zoho_sign_webhook_events`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `zoho_tokens`
--
ALTER TABLE `zoho_tokens`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `zoho_webhooks`
--
ALTER TABLE `zoho_webhooks`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `additional_charges`
--
ALTER TABLE `additional_charges`
  ADD CONSTRAINT `additional_charges_ibfk_1` FOREIGN KEY (`press_size_id`) REFERENCES `press_sizes` (`id`);

--
-- Constraints for table `api_tokens`
--
ALTER TABLE `api_tokens`
  ADD CONSTRAINT `api_tokens_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `categories`
--
ALTER TABLE `categories`
  ADD CONSTRAINT `categories_parent_id_foreign` FOREIGN KEY (`parent_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `cliq_users`
--
ALTER TABLE `cliq_users`
  ADD CONSTRAINT `cliq_users_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `data_rows`
--
ALTER TABLE `data_rows`
  ADD CONSTRAINT `data_rows_data_type_id_foreign` FOREIGN KEY (`data_type_id`) REFERENCES `data_types` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `designer_commission_targets`
--
ALTER TABLE `designer_commission_targets`
  ADD CONSTRAINT `designer_commission_targets_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `inventory_stock`
--
ALTER TABLE `inventory_stock`
  ADD CONSTRAINT `inventory_stock_mold_id_foreign` FOREIGN KEY (`mold_id`) REFERENCES `molds` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `inventory_transactions`
--
ALTER TABLE `inventory_transactions`
  ADD CONSTRAINT `inventory_transactions_mold_id_foreign` FOREIGN KEY (`mold_id`) REFERENCES `molds` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `inventory_transactions_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `menu_items`
--
ALTER TABLE `menu_items`
  ADD CONSTRAINT `menu_items_menu_id_foreign` FOREIGN KEY (`menu_id`) REFERENCES `menus` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `permission_role`
--
ALTER TABLE `permission_role`
  ADD CONSTRAINT `permission_role_permission_id_foreign` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `permission_role_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `regular_offset_pricings`
--
ALTER TABLE `regular_offset_pricings`
  ADD CONSTRAINT `regular_offset_pricings_ibfk_1` FOREIGN KEY (`press_size_id`) REFERENCES `press_sizes` (`id`);

--
-- Constraints for table `support_tickets`
--
ALTER TABLE `support_tickets`
  ADD CONSTRAINT `support_tickets_creator_id_foreign` FOREIGN KEY (`creator_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `support_ticket_activity_logs`
--
ALTER TABLE `support_ticket_activity_logs`
  ADD CONSTRAINT `support_ticket_activity_logs_actor_id_foreign` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `support_ticket_activity_logs_ticket_id_foreign` FOREIGN KEY (`ticket_id`) REFERENCES `support_tickets` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `support_ticket_assignments`
--
ALTER TABLE `support_ticket_assignments`
  ADD CONSTRAINT `support_ticket_assignments_assignee_id_foreign` FOREIGN KEY (`assignee_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `support_ticket_assignments_assigner_id_foreign` FOREIGN KEY (`assigner_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `support_ticket_assignments_ticket_id_foreign` FOREIGN KEY (`ticket_id`) REFERENCES `support_tickets` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `support_ticket_attachments`
--
ALTER TABLE `support_ticket_attachments`
  ADD CONSTRAINT `support_ticket_attachments_comment_id_foreign` FOREIGN KEY (`comment_id`) REFERENCES `support_ticket_comments` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `support_ticket_attachments_ticket_id_foreign` FOREIGN KEY (`ticket_id`) REFERENCES `support_tickets` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `support_ticket_attachments_uploaded_by_id_foreign` FOREIGN KEY (`uploaded_by_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `support_ticket_comments`
--
ALTER TABLE `support_ticket_comments`
  ADD CONSTRAINT `support_ticket_comments_author_id_foreign` FOREIGN KEY (`author_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `support_ticket_comments_ticket_id_foreign` FOREIGN KEY (`ticket_id`) REFERENCES `support_tickets` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `users_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`);

--
-- Constraints for table `user_roles`
--
ALTER TABLE `user_roles`
  ADD CONSTRAINT `user_roles_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `user_roles_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `uv_drip_off_pricings`
--
ALTER TABLE `uv_drip_off_pricings`
  ADD CONSTRAINT `uv_drip_off_pricings_ibfk_1` FOREIGN KEY (`press_size_id`) REFERENCES `press_sizes` (`id`);

--
-- Constraints for table `uv_printing_pricings`
--
ALTER TABLE `uv_printing_pricings`
  ADD CONSTRAINT `uv_printing_pricings_ibfk_1` FOREIGN KEY (`press_size_id`) REFERENCES `press_sizes` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
