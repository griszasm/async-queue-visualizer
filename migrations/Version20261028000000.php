<?php
namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261028000000 extends AbstractMigration
{
    public function getDescription(): string { return 'Create task and event tables'; }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE task (id VARCHAR(36) NOT NULL, round_id VARCHAR(36) NOT NULL, status VARCHAR(32) NOT NULL, attempts INT NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, last_error CLOB DEFAULT NULL, PRIMARY KEY(id, round_id))');
        $this->addSql('CREATE INDEX idx_task_round ON task (round_id, created_at)');
        $this->addSql('CREATE TABLE task_event (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, task_id VARCHAR(36) NOT NULL, round_id VARCHAR(36) NOT NULL, event_type VARCHAR(40) NOT NULL, message CLOB NOT NULL, created_at DATETIME NOT NULL)');
        $this->addSql('CREATE INDEX idx_event_round ON task_event (round_id, id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE task_event');
        $this->addSql('DROP TABLE task');
    }
}
