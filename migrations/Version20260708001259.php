<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260708001259 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE pickup_points (id BIGINT UNSIGNED AUTO_INCREMENT NOT NULL, external_id VARCHAR(255) NOT NULL, carrier VARCHAR(255) NOT NULL, type VARCHAR(20) NOT NULL, status VARCHAR(32) NOT NULL, city VARCHAR(255) NOT NULL, name VARCHAR(255) NOT NULL, address VARCHAR(255) NOT NULL, zip_code VARCHAR(255) NOT NULL, country VARCHAR(2) NOT NULL, latitude NUMERIC(10, 8) NOT NULL, longitude NUMERIC(11, 8) NOT NULL, opening_hours LONGTEXT DEFAULT NULL, created_at DATETIME NOT NULL, UNIQUE INDEX carrier_externalId_country (carrier, external_id, country), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE pickup_points');
    }
}
