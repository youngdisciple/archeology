-- =====================================================================
-- Archaeology database schema (MariaDB 10.2+ / InnoDB)
-- Converted from the PostgreSQL version.
-- Run this file first on a fresh database setup. It creates archeology.
-- To load optional fixtures afterward, import sample_data.sql into archeology.
--   mariadb -u YOUR_USER -p < data/sql/schema.sql
-- =====================================================================

CREATE DATABASE archeology;
USE archeology;

-- ---------------------------------------------------------------------
-- Clean slate (children first, so FKs don't block the drops)
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS discovery;
DROP TABLE IF EXISTS excavations;
DROP TABLE IF EXISTS artifacts;
DROP TABLE IF EXISTS archeological_site;
DROP TABLE IF EXISTS scientist;
DROP TABLE IF EXISTS cultures;
DROP TABLE IF EXISTS historical_period;
DROP TABLE IF EXISTS museum;

-- ---------------------------------------------------------------------
-- Independent tables (no foreign keys)
-- ---------------------------------------------------------------------
CREATE TABLE museum (
    museum_id       INT AUTO_INCREMENT PRIMARY KEY,
    museum_name     VARCHAR(150) NOT NULL,
    city            VARCHAR(100),
    foundation_date DATE,
    website         VARCHAR(255),
    museum_type     VARCHAR(50)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE historical_period (
    period_id     INT AUTO_INCREMENT PRIMARY KEY,
    period_name   VARCHAR(100) NOT NULL,
    description   TEXT,
    start_year    INT,          -- negative values = BCE
    end_year      INT,          -- negative values = BCE
    dating_method VARCHAR(100),
    CONSTRAINT chk_period_years
        CHECK (start_year IS NULL OR end_year IS NULL OR end_year >= start_year)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- Tables depending on museum / historical_period
-- ---------------------------------------------------------------------
CREATE TABLE cultures (
    culture_id         INT AUTO_INCREMENT PRIMARY KEY,
    culture_name       VARCHAR(100) NOT NULL,
    is_well_documented BOOLEAN NOT NULL DEFAULT FALSE,
    technology         TEXT,
    religion           TEXT,
    population_est     BIGINT CHECK (population_est IS NULL OR population_est >= 0),
    period_id          INT,
    CONSTRAINT fk_cultures_period
        FOREIGN KEY (period_id) REFERENCES historical_period (period_id)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE scientist (
    scientist_id        INT AUTO_INCREMENT PRIMARY KEY,
    first_name          VARCHAR(50) NOT NULL,
    last_name           VARCHAR(50) NOT NULL,
    degree              VARCHAR(50),
    specialization      VARCHAR(100),
    museum_id           INT,
    years_of_experience INT CHECK (years_of_experience IS NULL OR years_of_experience >= 0),
    is_active           BOOLEAN NOT NULL DEFAULT TRUE,
    biography           TEXT,
    CONSTRAINT fk_scientist_museum
        FOREIGN KEY (museum_id) REFERENCES museum (museum_id)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE archeological_site (
    site_id        INT AUTO_INCREMENT PRIMARY KEY,
    site_name      VARCHAR(150) NOT NULL,
    site_type      VARCHAR(50),
    discovery_date DATE,
    estimated_age  INT CHECK (estimated_age IS NULL OR estimated_age >= 0),  -- years
    longitude      DECIMAL(9,6) CHECK (longitude BETWEEN -180 AND 180),
    latitude       DECIMAL(8,6) CHECK (latitude  BETWEEN  -90 AND  90),
    country        VARCHAR(100),
    region         VARCHAR(100),
    description    TEXT,
    is_protected   BOOLEAN NOT NULL DEFAULT FALSE,
    period_id      INT,
    culture_id     INT,
    CONSTRAINT fk_site_period
        FOREIGN KEY (period_id)  REFERENCES historical_period (period_id)
        ON DELETE SET NULL,
    CONSTRAINT fk_site_culture
        FOREIGN KEY (culture_id) REFERENCES cultures (culture_id)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE artifacts (
    artifact_id     INT AUTO_INCREMENT PRIMARY KEY,
    artifact_name   VARCHAR(150) NOT NULL,
    estimated_value DECIMAL(14,2) CHECK (estimated_value IS NULL OR estimated_value >= 0),
    artifact_type   VARCHAR(50),
    museum_id       INT,
    `condition`     ENUM('mint', 'excellent', 'good', 'fair', 'poor'),   -- CONDITION is a reserved word in MariaDB: always use backticks
    material        VARCHAR(100),
    weight_in_g     DECIMAL(10,2) CHECK (weight_in_g  IS NULL OR weight_in_g  >= 0),
    height_in_cm    DECIMAL(8,2)  CHECK (height_in_cm IS NULL OR height_in_cm >= 0),
    CONSTRAINT fk_artifacts_museum
        FOREIGN KEY (museum_id) REFERENCES museum (museum_id)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- Tables depending on site / scientist / artifacts
-- ---------------------------------------------------------------------
CREATE TABLE excavations (
    excavation_id     INT AUTO_INCREMENT PRIMARY KEY,
    project_name      VARCHAR(150) NOT NULL,
    start_date        DATE,
    end_date          DATE,
    budget            DECIMAL(14,2) CHECK (budget IS NULL OR budget >= 0),
    area_excavated_m2 DECIMAL(10,2) CHECK (area_excavated_m2 IS NULL OR area_excavated_m2 >= 0),
    team_size         INT           CHECK (team_size IS NULL OR team_size > 0),
    notes             TEXT,
    site_id           INT NOT NULL,
    scientist_id      INT NOT NULL,
    CONSTRAINT chk_excavation_dates
        CHECK (start_date IS NULL OR end_date IS NULL OR end_date >= start_date),
    CONSTRAINT fk_excavations_site
        FOREIGN KEY (site_id)      REFERENCES archeological_site (site_id)
        ON DELETE RESTRICT,
    CONSTRAINT fk_excavations_scientist
        FOREIGN KEY (scientist_id) REFERENCES scientist (scientist_id)
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- Junction-style table: which artifact was found in which excavation
-- ---------------------------------------------------------------------
CREATE TABLE discovery (
    discovery_id   INT AUTO_INCREMENT PRIMARY KEY,
    discovery_date DATE,
    depth_found    DECIMAL(6,2) CHECK (depth_found IS NULL OR depth_found >= 0),  -- metres
    notes          TEXT,
    excavation_id  INT NOT NULL,
    artifact_id    INT NOT NULL,
    CONSTRAINT fk_discovery_excavation
        FOREIGN KEY (excavation_id) REFERENCES excavations (excavation_id)
        ON DELETE CASCADE,
    CONSTRAINT fk_discovery_artifact
        FOREIGN KEY (artifact_id)   REFERENCES artifacts (artifact_id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;


-- --------------------------------------------------------

--
-- Table structure for table `ws_users`
--

DROP TABLE IF EXISTS `ws_users`;
CREATE TABLE IF NOT EXISTS `ws_users` (
  `user_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` varchar(32) NOT NULL UNIQUE,
  `first_name` varchar(100) NOT NULL,
  `last_name` varchar(150) NOT NULL,
  `email` varchar(150) NOT NULL UNIQUE,
  `password` varchar(255) NOT NULL,
  `role` varchar(10) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;


--
-- Table structure for table `ws_log`
--

DROP TABLE IF EXISTS `ws_log`;
CREATE TABLE IF NOT EXISTS `ws_log` (
  `log_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `email` varchar(150) NOT NULL,
  `user_action` varchar(255) NOT NULL,
  `logged_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `user_id` int(10) UNSIGNED NOT NULL,
  PRIMARY KEY (`log_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;


--
-- Table structure for table `ws_rate_limits`
--

CREATE TABLE IF NOT EXISTS `ws_rate_limits` (
  `limit_key` varchar(191) COLLATE utf8mb4_bin NOT NULL,
  `window_start` datetime NOT NULL COMMENT 'EST (UTC-05:00) year-round',
  `request_count` int UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`limit_key`, `window_start`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;


-- ---------------------------------------------------------------------
-- Indexes: none needed here. InnoDB automatically creates an index on
-- every foreign key column, so the CREATE INDEX statements from the
-- PostgreSQL version are dropped (they would only make duplicates).
-- ---------------------------------------------------------------------
