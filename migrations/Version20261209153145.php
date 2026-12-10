<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261209153145 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Corrige le libellé du cahier des charges fonctionnel du SSI dans les documents consultés.';
    }

    public function up(Schema $schema): void
    {
        $this->abortIf(!$this->connection->getDatabasePlatform() instanceof AbstractMySQLPlatform, 'Migration can only be executed safely on \'mysql\'.');

        $this->addSql("UPDATE listedocconsulte SET LIBELLE_DOC = 'Cahier des charges fonctionnel du SSI' WHERE LIBELLE_DOC REGEXP '^[[:space:]]*Cahier[[:space:]]+des[[:space:]]+charges[[:space:]]+fonctionnelles[[:space:]]+du[[:space:]]+SSI[[:space:]]*$'");
    }

    public function down(Schema $schema): void
    {
        $this->abortIf(!$this->connection->getDatabasePlatform() instanceof AbstractMySQLPlatform, 'Migration can only be executed safely on \'mysql\'.');

        $this->addSql("UPDATE listedocconsulte SET LIBELLE_DOC = 'Cahier des charges fonctionnelles du SSI' WHERE LIBELLE_DOC = 'Cahier des charges fonctionnel du SSI'");
    }
}
