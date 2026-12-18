<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261216143249 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $jsonColumns = $this->connection->fetchAllAssociative('SELECT TABLE_NAME, COLUMN_NAME, IS_NULLABLE FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND COLUMN_COMMENT = "(DC2Type:json)"');

        foreach($jsonColumns as $jsonColumn) {
            $table = $jsonColumn['TABLE_NAME'];
            $column = $jsonColumn['COLUMN_NAME'];
            $emptyValue = $jsonColumn['IS_NULLABLE'] === 'YES' ? 'NULL' : "'[]'";

            $this->addSql("UPDATE $table SET $column = $emptyValue WHERE $column = ''");
        }

        $this->addSql('ALTER TABLE pv_authority CHANGE synonyms synonyms JSON NOT NULL, CHANGE translations translations JSON NOT NULL');
        $this->addSql('ALTER TABLE pv_beneficiary CHANGE synonyms synonyms JSON NOT NULL, CHANGE translations translations JSON NOT NULL');
        $this->addSql('ALTER TABLE pv_business_sector CHANGE synonyms synonyms JSON NOT NULL, CHANGE translations translations JSON NOT NULL');
        $this->addSql('ALTER TABLE pv_circular_economy_project CHANGE links links JSON NOT NULL, CHANGE videos videos JSON NOT NULL, CHANGE images images JSON NOT NULL, CHANGE files files JSON NOT NULL, CHANGE translations translations JSON NOT NULL');
        $this->addSql('ALTER TABLE pv_city CHANGE synonyms synonyms JSON NOT NULL, CHANGE translations translations JSON NOT NULL');
        $this->addSql('ALTER TABLE pv_community_submission CHANGE submission_data submission_data JSON NOT NULL, CHANGE created_at created_at DATETIME NOT NULL');
        $this->addSql('ALTER TABLE pv_contact CHANGE translations translations JSON NOT NULL');
        $this->addSql('ALTER TABLE pv_contact_group CHANGE synonyms synonyms JSON NOT NULL, CHANGE translations translations JSON NOT NULL');
        $this->addSql('ALTER TABLE pv_country CHANGE synonyms synonyms JSON NOT NULL, CHANGE translations translations JSON NOT NULL');
        $this->addSql('ALTER TABLE pv_education CHANGE links links JSON NOT NULL, CHANGE videos videos JSON NOT NULL, CHANGE images images JSON NOT NULL, CHANGE files files JSON NOT NULL, CHANGE translations translations JSON NOT NULL');
        $this->addSql('ALTER TABLE pv_education_type CHANGE synonyms synonyms JSON NOT NULL, CHANGE translations translations JSON NOT NULL');
        $this->addSql('ALTER TABLE pv_employment CHANGE translations translations JSON NOT NULL');
        $this->addSql('ALTER TABLE pv_event CHANGE programs programs JSON NOT NULL, CHANGE links links JSON NOT NULL, CHANGE videos videos JSON NOT NULL, CHANGE images images JSON NOT NULL, CHANGE files files JSON NOT NULL, CHANGE translations translations JSON NOT NULL');
        $this->addSql('ALTER TABLE pv_event_collection CHANGE selection selection JSON NOT NULL, CHANGE filters filters JSON NOT NULL');
        $this->addSql('ALTER TABLE pv_financial_support CHANGE logo logo JSON DEFAULT NULL, CHANGE links links JSON NOT NULL, CHANGE contacts contacts JSON NOT NULL, CHANGE translations translations JSON NOT NULL');
        $this->addSql('ALTER TABLE pv_geographic_region CHANGE synonyms synonyms JSON NOT NULL, CHANGE translations translations JSON NOT NULL');
        $this->addSql('ALTER TABLE pv_inbox CHANGE data data JSON NOT NULL, CHANGE normalized_data normalized_data JSON NOT NULL');
        $this->addSql('ALTER TABLE pv_instrument CHANGE synonyms synonyms JSON NOT NULL, CHANGE translations translations JSON NOT NULL');
        $this->addSql('ALTER TABLE pv_interactive_graphic CHANGE config config JSON NOT NULL');
        $this->addSql('ALTER TABLE pv_job CHANGE links links JSON NOT NULL, CHANGE files files JSON NOT NULL, CHANGE translations translations JSON NOT NULL');
        $this->addSql('ALTER TABLE pv_language CHANGE synonyms synonyms JSON NOT NULL, CHANGE translations translations JSON NOT NULL');
        $this->addSql('ALTER TABLE pv_location CHANGE synonyms synonyms JSON NOT NULL, CHANGE translations translations JSON NOT NULL');
        $this->addSql('ALTER TABLE pv_post CHANGE links links JSON NOT NULL, CHANGE videos videos JSON NOT NULL, CHANGE images images JSON NOT NULL, CHANGE files files JSON NOT NULL, CHANGE translations translations JSON NOT NULL');
        $this->addSql('ALTER TABLE pv_program CHANGE synonyms synonyms JSON NOT NULL, CHANGE translations translations JSON NOT NULL');
        $this->addSql('ALTER TABLE pv_project CHANGE financing financing JSON NOT NULL, CHANGE dates dates JSON NOT NULL, CHANGE contacts contacts JSON NOT NULL, CHANGE links links JSON NOT NULL, CHANGE videos videos JSON NOT NULL, CHANGE images images JSON NOT NULL, CHANGE files files JSON NOT NULL, CHANGE translations translations JSON NOT NULL');
        $this->addSql('ALTER TABLE pv_project_collection CHANGE selection selection JSON NOT NULL, CHANGE filters filters JSON NOT NULL');
        $this->addSql('ALTER TABLE pv_project_type CHANGE synonyms synonyms JSON NOT NULL, CHANGE translations translations JSON NOT NULL');
        $this->addSql('ALTER TABLE pv_publication CHANGE authors authors JSON NOT NULL, CHANGE organizations organizations JSON NOT NULL, CHANGE translations translations JSON NOT NULL, CHANGE files files JSON NOT NULL');
        $this->addSql('ALTER TABLE pv_region CHANGE synonyms synonyms JSON NOT NULL, CHANGE translations translations JSON NOT NULL');
        $this->addSql('ALTER TABLE pv_state CHANGE synonyms synonyms JSON NOT NULL, CHANGE translations translations JSON NOT NULL');
        $this->addSql('ALTER TABLE pv_stint CHANGE synonyms synonyms JSON NOT NULL, CHANGE translations translations JSON NOT NULL');
        $this->addSql('ALTER TABLE pv_tag CHANGE synonyms synonyms JSON NOT NULL, CHANGE translations translations JSON NOT NULL');
        $this->addSql('ALTER TABLE pv_topic CHANGE synonyms synonyms JSON NOT NULL, CHANGE translations translations JSON NOT NULL');
        $this->addSql('ALTER TABLE pv_user CHANGE roles roles JSON NOT NULL, CHANGE notifications notifications JSON NOT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE pv_authority CHANGE synonyms synonyms LONGTEXT NOT NULL COMMENT \'(DC2Type:json)\', CHANGE translations translations LONGTEXT NOT NULL COMMENT \'(DC2Type:json)\'');
        $this->addSql('ALTER TABLE pv_beneficiary CHANGE synonyms synonyms LONGTEXT NOT NULL COMMENT \'(DC2Type:json)\', CHANGE translations translations LONGTEXT NOT NULL COMMENT \'(DC2Type:json)\'');
        $this->addSql('ALTER TABLE pv_business_sector CHANGE synonyms synonyms LONGTEXT NOT NULL COMMENT \'(DC2Type:json)\', CHANGE translations translations LONGTEXT NOT NULL COMMENT \'(DC2Type:json)\'');
        $this->addSql('ALTER TABLE pv_circular_economy_project CHANGE links links LONGTEXT NOT NULL COMMENT \'(DC2Type:json)\', CHANGE videos videos LONGTEXT NOT NULL COMMENT \'(DC2Type:json)\', CHANGE images images LONGTEXT NOT NULL COMMENT \'(DC2Type:json)\', CHANGE files files LONGTEXT NOT NULL COMMENT \'(DC2Type:json)\', CHANGE translations translations LONGTEXT NOT NULL COMMENT \'(DC2Type:json)\'');
        $this->addSql('ALTER TABLE pv_city CHANGE synonyms synonyms LONGTEXT NOT NULL COMMENT \'(DC2Type:json)\', CHANGE translations translations LONGTEXT NOT NULL COMMENT \'(DC2Type:json)\'');
        $this->addSql('ALTER TABLE pv_community_submission CHANGE submission_data submission_data LONGTEXT NOT NULL COMMENT \'(DC2Type:json)\', CHANGE created_at created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\'');
        $this->addSql('ALTER TABLE pv_contact CHANGE translations translations LONGTEXT NOT NULL COMMENT \'(DC2Type:json)\'');
        $this->addSql('ALTER TABLE pv_contact_group CHANGE synonyms synonyms LONGTEXT NOT NULL COMMENT \'(DC2Type:json)\', CHANGE translations translations LONGTEXT NOT NULL COMMENT \'(DC2Type:json)\'');
        $this->addSql('ALTER TABLE pv_country CHANGE synonyms synonyms LONGTEXT NOT NULL COMMENT \'(DC2Type:json)\', CHANGE translations translations LONGTEXT NOT NULL COMMENT \'(DC2Type:json)\'');
        $this->addSql('ALTER TABLE pv_education CHANGE links links LONGTEXT NOT NULL COMMENT \'(DC2Type:json)\', CHANGE videos videos LONGTEXT NOT NULL COMMENT \'(DC2Type:json)\', CHANGE images images LONGTEXT NOT NULL COMMENT \'(DC2Type:json)\', CHANGE files files LONGTEXT NOT NULL COMMENT \'(DC2Type:json)\', CHANGE translations translations LONGTEXT NOT NULL COMMENT \'(DC2Type:json)\'');
        $this->addSql('ALTER TABLE pv_education_type CHANGE synonyms synonyms LONGTEXT NOT NULL COMMENT \'(DC2Type:json)\', CHANGE translations translations LONGTEXT NOT NULL COMMENT \'(DC2Type:json)\'');
        $this->addSql('ALTER TABLE pv_employment CHANGE translations translations LONGTEXT NOT NULL COMMENT \'(DC2Type:json)\'');
        $this->addSql('ALTER TABLE pv_event CHANGE programs programs LONGTEXT NOT NULL COMMENT \'(DC2Type:json)\', CHANGE links links LONGTEXT NOT NULL COMMENT \'(DC2Type:json)\', CHANGE videos videos LONGTEXT NOT NULL COMMENT \'(DC2Type:json)\', CHANGE images images LONGTEXT NOT NULL COMMENT \'(DC2Type:json)\', CHANGE files files LONGTEXT NOT NULL COMMENT \'(DC2Type:json)\', CHANGE translations translations LONGTEXT NOT NULL COMMENT \'(DC2Type:json)\'');
        $this->addSql('ALTER TABLE pv_event_collection CHANGE selection selection LONGTEXT NOT NULL COMMENT \'(DC2Type:json)\', CHANGE filters filters LONGTEXT NOT NULL COMMENT \'(DC2Type:json)\'');
        $this->addSql('ALTER TABLE pv_financial_support CHANGE logo logo LONGTEXT DEFAULT NULL COMMENT \'(DC2Type:json)\', CHANGE links links LONGTEXT NOT NULL COMMENT \'(DC2Type:json)\', CHANGE contacts contacts LONGTEXT NOT NULL COMMENT \'(DC2Type:json)\', CHANGE translations translations LONGTEXT NOT NULL COMMENT \'(DC2Type:json)\'');
        $this->addSql('ALTER TABLE pv_geographic_region CHANGE synonyms synonyms LONGTEXT NOT NULL COMMENT \'(DC2Type:json)\', CHANGE translations translations LONGTEXT NOT NULL COMMENT \'(DC2Type:json)\'');
        $this->addSql('ALTER TABLE pv_inbox CHANGE data data LONGTEXT NOT NULL COMMENT \'(DC2Type:json)\', CHANGE normalized_data normalized_data LONGTEXT NOT NULL COMMENT \'(DC2Type:json)\'');
        $this->addSql('ALTER TABLE pv_instrument CHANGE synonyms synonyms LONGTEXT NOT NULL COMMENT \'(DC2Type:json)\', CHANGE translations translations LONGTEXT NOT NULL COMMENT \'(DC2Type:json)\'');
        $this->addSql('ALTER TABLE pv_interactive_graphic CHANGE config config LONGTEXT NOT NULL COMMENT \'(DC2Type:json)\'');
        $this->addSql('ALTER TABLE pv_job CHANGE links links LONGTEXT NOT NULL COMMENT \'(DC2Type:json)\', CHANGE files files LONGTEXT NOT NULL COMMENT \'(DC2Type:json)\', CHANGE translations translations LONGTEXT NOT NULL COMMENT \'(DC2Type:json)\'');
        $this->addSql('ALTER TABLE pv_language CHANGE synonyms synonyms LONGTEXT NOT NULL COMMENT \'(DC2Type:json)\', CHANGE translations translations LONGTEXT NOT NULL COMMENT \'(DC2Type:json)\'');
        $this->addSql('ALTER TABLE pv_location CHANGE synonyms synonyms LONGTEXT NOT NULL COMMENT \'(DC2Type:json)\', CHANGE translations translations LONGTEXT NOT NULL COMMENT \'(DC2Type:json)\'');
        $this->addSql('ALTER TABLE pv_post CHANGE links links LONGTEXT NOT NULL COMMENT \'(DC2Type:json)\', CHANGE videos videos LONGTEXT NOT NULL COMMENT \'(DC2Type:json)\', CHANGE images images LONGTEXT NOT NULL COMMENT \'(DC2Type:json)\', CHANGE files files LONGTEXT NOT NULL COMMENT \'(DC2Type:json)\', CHANGE translations translations LONGTEXT NOT NULL COMMENT \'(DC2Type:json)\'');
        $this->addSql('ALTER TABLE pv_program CHANGE synonyms synonyms LONGTEXT NOT NULL COMMENT \'(DC2Type:json)\', CHANGE translations translations LONGTEXT NOT NULL COMMENT \'(DC2Type:json)\'');
        $this->addSql('ALTER TABLE pv_project CHANGE financing financing LONGTEXT NOT NULL COMMENT \'(DC2Type:json)\', CHANGE dates dates LONGTEXT NOT NULL COMMENT \'(DC2Type:json)\', CHANGE contacts contacts LONGTEXT NOT NULL COMMENT \'(DC2Type:json)\', CHANGE links links LONGTEXT NOT NULL COMMENT \'(DC2Type:json)\', CHANGE videos videos LONGTEXT NOT NULL COMMENT \'(DC2Type:json)\', CHANGE images images LONGTEXT NOT NULL COMMENT \'(DC2Type:json)\', CHANGE files files LONGTEXT NOT NULL COMMENT \'(DC2Type:json)\', CHANGE translations translations LONGTEXT NOT NULL COMMENT \'(DC2Type:json)\'');
        $this->addSql('ALTER TABLE pv_project_collection CHANGE selection selection LONGTEXT NOT NULL COMMENT \'(DC2Type:json)\', CHANGE filters filters LONGTEXT NOT NULL COMMENT \'(DC2Type:json)\'');
        $this->addSql('ALTER TABLE pv_project_type CHANGE synonyms synonyms LONGTEXT NOT NULL COMMENT \'(DC2Type:json)\', CHANGE translations translations LONGTEXT NOT NULL COMMENT \'(DC2Type:json)\'');
        $this->addSql('ALTER TABLE pv_publication CHANGE authors authors LONGTEXT NOT NULL COMMENT \'(DC2Type:json)\', CHANGE organizations organizations LONGTEXT NOT NULL COMMENT \'(DC2Type:json)\', CHANGE files files LONGTEXT NOT NULL COMMENT \'(DC2Type:json)\', CHANGE translations translations LONGTEXT NOT NULL COMMENT \'(DC2Type:json)\'');
        $this->addSql('ALTER TABLE pv_region CHANGE synonyms synonyms LONGTEXT NOT NULL COMMENT \'(DC2Type:json)\', CHANGE translations translations LONGTEXT NOT NULL COMMENT \'(DC2Type:json)\'');
        $this->addSql('ALTER TABLE pv_state CHANGE synonyms synonyms LONGTEXT NOT NULL COMMENT \'(DC2Type:json)\', CHANGE translations translations LONGTEXT NOT NULL COMMENT \'(DC2Type:json)\'');
        $this->addSql('ALTER TABLE pv_stint CHANGE synonyms synonyms LONGTEXT NOT NULL COMMENT \'(DC2Type:json)\', CHANGE translations translations LONGTEXT NOT NULL COMMENT \'(DC2Type:json)\'');
        $this->addSql('ALTER TABLE pv_tag CHANGE synonyms synonyms LONGTEXT NOT NULL COMMENT \'(DC2Type:json)\', CHANGE translations translations LONGTEXT NOT NULL COMMENT \'(DC2Type:json)\'');
        $this->addSql('ALTER TABLE pv_topic CHANGE synonyms synonyms LONGTEXT NOT NULL COMMENT \'(DC2Type:json)\', CHANGE translations translations LONGTEXT NOT NULL COMMENT \'(DC2Type:json)\'');
        $this->addSql('ALTER TABLE pv_user CHANGE roles roles LONGTEXT NOT NULL COMMENT \'(DC2Type:json)\', CHANGE notifications notifications LONGTEXT NOT NULL COMMENT \'(DC2Type:json)\'');
    }
}
