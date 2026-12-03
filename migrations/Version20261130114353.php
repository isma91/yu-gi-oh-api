<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261130114353 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE archetype (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(255) NOT NULL, slug_name VARCHAR(255) NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, UNIQUE INDEX UNIQ_E1D5BCE3C6E66724 (slug_name), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE card (id INT AUTO_INCREMENT NOT NULL, category_id INT NOT NULL, sub_category_id INT DEFAULT NULL, type_id INT DEFAULT NULL, attribute_id INT DEFAULT NULL, uuid BINARY(16) NOT NULL COMMENT \'(DC2Type:uuid)\', konami_id INT DEFAULT NULL, ygoprodeck_id INT NOT NULL, level INT DEFAULT NULL, card_rank INT DEFAULT NULL, link_rating INT DEFAULT NULL, pendulum_scale INT DEFAULT NULL, atk INT DEFAULT NULL, is_atk_unknown TINYINT(1) DEFAULT 0 NOT NULL, def INT DEFAULT NULL, is_def_unknown TINYINT(1) DEFAULT 0 NOT NULL, is_effect TINYINT(1) DEFAULT NULL, is_pendulum TINYINT(1) DEFAULT 0 NOT NULL, tcg_release_date DATE DEFAULT NULL, ocg_release_date DATE DEFAULT NULL, removed_at DATETIME DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, UNIQUE INDEX UNIQ_161498D3D17F50A6 (uuid), UNIQUE INDEX UNIQ_161498D3975945D0 (konami_id), UNIQUE INDEX UNIQ_161498D3519CE9 (ygoprodeck_id), INDEX IDX_161498D312469DE2 (category_id), INDEX IDX_161498D3F7BFE87C (sub_category_id), INDEX IDX_161498D3C54C8C93 (type_id), INDEX IDX_161498D3B6E62EFA (attribute_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE card_sub_type (card_id INT NOT NULL, sub_type_id INT NOT NULL, INDEX IDX_1279066B4ACC9A20 (card_id), INDEX IDX_1279066BBA94D067 (sub_type_id), PRIMARY KEY(card_id, sub_type_id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE card_archetype (card_id INT NOT NULL, archetype_id INT NOT NULL, INDEX IDX_95DD5FB74ACC9A20 (card_id), INDEX IDX_95DD5FB7732C6CC7 (archetype_id), PRIMARY KEY(card_id, archetype_id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE card_link_arrow (card_id INT NOT NULL, link_arrow_id INT NOT NULL, INDEX IDX_1BFE2FEE4ACC9A20 (card_id), INDEX IDX_1BFE2FEEFD5E16D6 (link_arrow_id), PRIMARY KEY(card_id, link_arrow_id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE card_format (card_id INT NOT NULL, format_id INT NOT NULL, INDEX IDX_AC8521AB4ACC9A20 (card_id), INDEX IDX_AC8521ABD629F605 (format_id), PRIMARY KEY(card_id, format_id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE card_attribute (id INT AUTO_INCREMENT NOT NULL, name_en VARCHAR(255) NOT NULL, name_fr VARCHAR(255) DEFAULT NULL, slug_name_en VARCHAR(255) NOT NULL, slug_name_fr VARCHAR(255) DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, UNIQUE INDEX UNIQ_8E720CAF76B037F5 (slug_name_en), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE card_collection (id INT AUTO_INCREMENT NOT NULL, user_id INT NOT NULL, picture_id INT DEFAULT NULL, uuid BINARY(16) NOT NULL COMMENT \'(DC2Type:uuid)\', name VARCHAR(255) NOT NULL, slug_name VARCHAR(255) NOT NULL, description LONGTEXT DEFAULT NULL, is_public TINYINT(1) DEFAULT 0 NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, UNIQUE INDEX UNIQ_903FF83CD17F50A6 (uuid), INDEX IDX_903FF83CA76ED395 (user_id), INDEX IDX_903FF83CEE45BDBF (picture_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE card_collection_item (id INT AUTO_INCREMENT NOT NULL, card_collection_id INT NOT NULL, card_id INT NOT NULL, print_id INT DEFAULT NULL, quantity INT NOT NULL, card_condition VARCHAR(20) DEFAULT NULL, edition VARCHAR(20) DEFAULT NULL, INDEX IDX_3B4B167D21339FDC (card_collection_id), INDEX IDX_3B4B167D4ACC9A20 (card_id), INDEX IDX_3B4B167DC62133AC (print_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE card_import_state (id INT AUTO_INCREMENT NOT NULL, card_id INT NOT NULL, source_hash VARCHAR(64) DEFAULT NULL, seen_in_version VARCHAR(20) DEFAULT NULL, ygoresources_synced_at DATETIME DEFAULT NULL, failures JSON NOT NULL COMMENT \'(DC2Type:json)\', created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, UNIQUE INDEX UNIQ_5EFBD3304ACC9A20 (card_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE card_picture (id INT AUTO_INCREMENT NOT NULL, card_id INT NOT NULL, uuid BINARY(16) NOT NULL COMMENT \'(DC2Type:uuid)\', picture LONGTEXT DEFAULT NULL, picture_small LONGTEXT DEFAULT NULL, artwork LONGTEXT DEFAULT NULL, id_ygo INT NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, UNIQUE INDEX UNIQ_41C1C5FFD17F50A6 (uuid), UNIQUE INDEX UNIQ_41C1C5FFCD74E33E (id_ygo), INDEX IDX_41C1C5FF4ACC9A20 (card_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE card_print (id INT AUTO_INCREMENT NOT NULL, card_id INT NOT NULL, set_id INT DEFAULT NULL, rarity_id INT DEFAULT NULL, code VARCHAR(50) NOT NULL, language VARCHAR(2) NOT NULL, source VARCHAR(20) NOT NULL, release_date DATE DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, INDEX IDX_2DE28DA04ACC9A20 (card_id), INDEX IDX_2DE28DA010FB0D18 (set_id), INDEX IDX_2DE28DA0F3747573 (rarity_id), UNIQUE INDEX UNIQ_2DE28DA04ACC9A2077153098F3747573D4DB71B5 (card_id, code, rarity_id, language), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE card_text_history (id INT AUTO_INCREMENT NOT NULL, card_id INT NOT NULL, language VARCHAR(2) NOT NULL, name VARCHAR(255) NOT NULL, description LONGTEXT DEFAULT NULL, pendulum_description LONGTEXT DEFAULT NULL, replaced_at DATETIME NOT NULL, INDEX IDX_1326F1714ACC9A20 (card_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE card_translation (id INT AUTO_INCREMENT NOT NULL, card_id INT NOT NULL, language VARCHAR(2) NOT NULL, source VARCHAR(20) NOT NULL, name VARCHAR(255) NOT NULL, slug_name VARCHAR(255) NOT NULL, description LONGTEXT DEFAULT NULL, slug_description LONGTEXT DEFAULT NULL, pendulum_description LONGTEXT DEFAULT NULL, slug_pendulum_description LONGTEXT DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, INDEX IDX_53BD1AF54ACC9A20 (card_id), UNIQUE INDEX UNIQ_53BD1AF54ACC9A20D4DB71B5 (card_id, language), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE category (id INT AUTO_INCREMENT NOT NULL, name_en VARCHAR(255) NOT NULL, name_fr VARCHAR(255) DEFAULT NULL, slug_name_en VARCHAR(255) NOT NULL, slug_name_fr VARCHAR(255) DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, UNIQUE INDEX UNIQ_64C19C176B037F5 (slug_name_en), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE category_sub_category (category_id INT NOT NULL, sub_category_id INT NOT NULL, INDEX IDX_6634D40A12469DE2 (category_id), INDEX IDX_6634D40AF7BFE87C (sub_category_id), PRIMARY KEY(category_id, sub_category_id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE country (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(255) NOT NULL, slug_name VARCHAR(255) NOT NULL, alpha2 VARCHAR(2) NOT NULL, alpha3 VARCHAR(3) NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE database_ygo (id INT AUTO_INCREMENT NOT NULL, database_version VARCHAR(20) DEFAULT NULL, last_update DATETIME DEFAULT NULL, ygoresources_revision INT DEFAULT NULL, syncing_version VARCHAR(20) DEFAULT NULL, sync_offset INT DEFAULT 0 NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE deck (id INT AUTO_INCREMENT NOT NULL, user_id INT NOT NULL, picture_id INT DEFAULT NULL, uuid BINARY(16) NOT NULL COMMENT \'(DC2Type:uuid)\', name VARCHAR(255) NOT NULL, slug_name VARCHAR(255) NOT NULL, description LONGTEXT DEFAULT NULL, is_public TINYINT(1) DEFAULT 0 NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, UNIQUE INDEX UNIQ_4FAC3637D17F50A6 (uuid), INDEX IDX_4FAC3637A76ED395 (user_id), INDEX IDX_4FAC3637EE45BDBF (picture_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE deck_card (id INT AUTO_INCREMENT NOT NULL, deck_id INT NOT NULL, card_id INT NOT NULL, picture_id INT DEFAULT NULL, zone VARCHAR(20) NOT NULL, quantity INT NOT NULL, INDEX IDX_2AF3DCED111948DC (deck_id), INDEX IDX_2AF3DCED4ACC9A20 (card_id), INDEX IDX_2AF3DCEDEE45BDBF (picture_id), UNIQUE INDEX UNIQ_2AF3DCED111948DC4ACC9A20A0EBC007 (deck_id, card_id, zone), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE format (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(255) NOT NULL, slug_name VARCHAR(255) NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, UNIQUE INDEX UNIQ_DEBA72DFC6E66724 (slug_name), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE link_arrow (id INT AUTO_INCREMENT NOT NULL, name_en VARCHAR(255) NOT NULL, name_fr VARCHAR(255) DEFAULT NULL, slug_name_en VARCHAR(255) NOT NULL, slug_name_fr VARCHAR(255) DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, UNIQUE INDEX UNIQ_778CB2E076B037F5 (slug_name_en), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE maxmind_version (id INT AUTO_INCREMENT NOT NULL, asn DATETIME DEFAULT NULL, country DATETIME DEFAULT NULL, city DATETIME DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE rarity (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(255) NOT NULL, slug_name VARCHAR(255) NOT NULL, code VARCHAR(20) DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, UNIQUE INDEX UNIQ_B7C0BE46C6E66724 (slug_name), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE `set` (id INT AUTO_INCREMENT NOT NULL, code VARCHAR(255) NOT NULL, name VARCHAR(255) NOT NULL, slug_name VARCHAR(255) NOT NULL, nb_card INT DEFAULT NULL, release_date DATE DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, UNIQUE INDEX UNIQ_E61425DC5E237E06 (name), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE sub_category (id INT AUTO_INCREMENT NOT NULL, name_en VARCHAR(255) NOT NULL, name_fr VARCHAR(255) DEFAULT NULL, slug_name_en VARCHAR(255) NOT NULL, slug_name_fr VARCHAR(255) DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, UNIQUE INDEX UNIQ_BCE3F79876B037F5 (slug_name_en), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE sub_type (id INT AUTO_INCREMENT NOT NULL, name_en VARCHAR(255) NOT NULL, name_fr VARCHAR(255) DEFAULT NULL, slug_name_en VARCHAR(255) NOT NULL, slug_name_fr VARCHAR(255) DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, UNIQUE INDEX UNIQ_AB48C8E876B037F5 (slug_name_en), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE type (id INT AUTO_INCREMENT NOT NULL, name_en VARCHAR(255) NOT NULL, name_fr VARCHAR(255) DEFAULT NULL, slug_name_en VARCHAR(255) NOT NULL, slug_name_fr VARCHAR(255) DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, UNIQUE INDEX UNIQ_8CDE572976B037F5 (slug_name_en), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE user (id INT AUTO_INCREMENT NOT NULL, username VARCHAR(180) NOT NULL, roles JSON NOT NULL COMMENT \'(DC2Type:json)\', password VARCHAR(255) NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, deleted_at DATETIME DEFAULT NULL, UNIQUE INDEX UNIQ_8D93D649F85E0677 (username), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE user_token (id INT AUTO_INCREMENT NOT NULL, user_id INT NOT NULL, session_uuid BINARY(16) NOT NULL COMMENT \'(DC2Type:uuid)\', jti VARCHAR(64) NOT NULL, refresh_token_hash VARCHAR(64) NOT NULL, access_expires_at DATETIME NOT NULL, refresh_expires_at DATETIME NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, UNIQUE INDEX UNIQ_BDF55A63C53CF2EA (jti), UNIQUE INDEX UNIQ_BDF55A637288F9EC (refresh_token_hash), INDEX IDX_BDF55A63A76ED395 (user_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE user_tracking (id INT AUTO_INCREMENT NOT NULL, user_id INT NOT NULL, session_uuid BINARY(16) NOT NULL COMMENT \'(DC2Type:uuid)\', info JSON NOT NULL COMMENT \'(DC2Type:json)\', route LONGTEXT DEFAULT NULL, fingerprint VARCHAR(64) NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, INDEX IDX_48F1861CA76ED395 (user_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE card ADD CONSTRAINT FK_161498D312469DE2 FOREIGN KEY (category_id) REFERENCES category (id)');
        $this->addSql('ALTER TABLE card ADD CONSTRAINT FK_161498D3F7BFE87C FOREIGN KEY (sub_category_id) REFERENCES sub_category (id)');
        $this->addSql('ALTER TABLE card ADD CONSTRAINT FK_161498D3C54C8C93 FOREIGN KEY (type_id) REFERENCES type (id)');
        $this->addSql('ALTER TABLE card ADD CONSTRAINT FK_161498D3B6E62EFA FOREIGN KEY (attribute_id) REFERENCES card_attribute (id)');
        $this->addSql('ALTER TABLE card_sub_type ADD CONSTRAINT FK_1279066B4ACC9A20 FOREIGN KEY (card_id) REFERENCES card (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE card_sub_type ADD CONSTRAINT FK_1279066BBA94D067 FOREIGN KEY (sub_type_id) REFERENCES sub_type (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE card_archetype ADD CONSTRAINT FK_95DD5FB74ACC9A20 FOREIGN KEY (card_id) REFERENCES card (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE card_archetype ADD CONSTRAINT FK_95DD5FB7732C6CC7 FOREIGN KEY (archetype_id) REFERENCES archetype (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE card_link_arrow ADD CONSTRAINT FK_1BFE2FEE4ACC9A20 FOREIGN KEY (card_id) REFERENCES card (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE card_link_arrow ADD CONSTRAINT FK_1BFE2FEEFD5E16D6 FOREIGN KEY (link_arrow_id) REFERENCES link_arrow (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE card_format ADD CONSTRAINT FK_AC8521AB4ACC9A20 FOREIGN KEY (card_id) REFERENCES card (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE card_format ADD CONSTRAINT FK_AC8521ABD629F605 FOREIGN KEY (format_id) REFERENCES format (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE card_collection ADD CONSTRAINT FK_903FF83CA76ED395 FOREIGN KEY (user_id) REFERENCES user (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE card_collection ADD CONSTRAINT FK_903FF83CEE45BDBF FOREIGN KEY (picture_id) REFERENCES card_picture (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE card_collection_item ADD CONSTRAINT FK_3B4B167D21339FDC FOREIGN KEY (card_collection_id) REFERENCES card_collection (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE card_collection_item ADD CONSTRAINT FK_3B4B167D4ACC9A20 FOREIGN KEY (card_id) REFERENCES card (id)');
        $this->addSql('ALTER TABLE card_collection_item ADD CONSTRAINT FK_3B4B167DC62133AC FOREIGN KEY (print_id) REFERENCES card_print (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE card_import_state ADD CONSTRAINT FK_5EFBD3304ACC9A20 FOREIGN KEY (card_id) REFERENCES card (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE card_picture ADD CONSTRAINT FK_41C1C5FF4ACC9A20 FOREIGN KEY (card_id) REFERENCES card (id)');
        $this->addSql('ALTER TABLE card_print ADD CONSTRAINT FK_2DE28DA04ACC9A20 FOREIGN KEY (card_id) REFERENCES card (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE card_print ADD CONSTRAINT FK_2DE28DA010FB0D18 FOREIGN KEY (set_id) REFERENCES `set` (id)');
        $this->addSql('ALTER TABLE card_print ADD CONSTRAINT FK_2DE28DA0F3747573 FOREIGN KEY (rarity_id) REFERENCES rarity (id)');
        $this->addSql('ALTER TABLE card_text_history ADD CONSTRAINT FK_1326F1714ACC9A20 FOREIGN KEY (card_id) REFERENCES card (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE card_translation ADD CONSTRAINT FK_53BD1AF54ACC9A20 FOREIGN KEY (card_id) REFERENCES card (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE category_sub_category ADD CONSTRAINT FK_6634D40A12469DE2 FOREIGN KEY (category_id) REFERENCES category (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE category_sub_category ADD CONSTRAINT FK_6634D40AF7BFE87C FOREIGN KEY (sub_category_id) REFERENCES sub_category (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE deck ADD CONSTRAINT FK_4FAC3637A76ED395 FOREIGN KEY (user_id) REFERENCES user (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE deck ADD CONSTRAINT FK_4FAC3637EE45BDBF FOREIGN KEY (picture_id) REFERENCES card_picture (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE deck_card ADD CONSTRAINT FK_2AF3DCED111948DC FOREIGN KEY (deck_id) REFERENCES deck (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE deck_card ADD CONSTRAINT FK_2AF3DCED4ACC9A20 FOREIGN KEY (card_id) REFERENCES card (id)');
        $this->addSql('ALTER TABLE deck_card ADD CONSTRAINT FK_2AF3DCEDEE45BDBF FOREIGN KEY (picture_id) REFERENCES card_picture (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE user_token ADD CONSTRAINT FK_BDF55A63A76ED395 FOREIGN KEY (user_id) REFERENCES user (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE user_tracking ADD CONSTRAINT FK_48F1861CA76ED395 FOREIGN KEY (user_id) REFERENCES user (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE card DROP FOREIGN KEY FK_161498D312469DE2');
        $this->addSql('ALTER TABLE card DROP FOREIGN KEY FK_161498D3F7BFE87C');
        $this->addSql('ALTER TABLE card DROP FOREIGN KEY FK_161498D3C54C8C93');
        $this->addSql('ALTER TABLE card DROP FOREIGN KEY FK_161498D3B6E62EFA');
        $this->addSql('ALTER TABLE card_sub_type DROP FOREIGN KEY FK_1279066B4ACC9A20');
        $this->addSql('ALTER TABLE card_sub_type DROP FOREIGN KEY FK_1279066BBA94D067');
        $this->addSql('ALTER TABLE card_archetype DROP FOREIGN KEY FK_95DD5FB74ACC9A20');
        $this->addSql('ALTER TABLE card_archetype DROP FOREIGN KEY FK_95DD5FB7732C6CC7');
        $this->addSql('ALTER TABLE card_link_arrow DROP FOREIGN KEY FK_1BFE2FEE4ACC9A20');
        $this->addSql('ALTER TABLE card_link_arrow DROP FOREIGN KEY FK_1BFE2FEEFD5E16D6');
        $this->addSql('ALTER TABLE card_format DROP FOREIGN KEY FK_AC8521AB4ACC9A20');
        $this->addSql('ALTER TABLE card_format DROP FOREIGN KEY FK_AC8521ABD629F605');
        $this->addSql('ALTER TABLE card_collection DROP FOREIGN KEY FK_903FF83CA76ED395');
        $this->addSql('ALTER TABLE card_collection DROP FOREIGN KEY FK_903FF83CEE45BDBF');
        $this->addSql('ALTER TABLE card_collection_item DROP FOREIGN KEY FK_3B4B167D21339FDC');
        $this->addSql('ALTER TABLE card_collection_item DROP FOREIGN KEY FK_3B4B167D4ACC9A20');
        $this->addSql('ALTER TABLE card_collection_item DROP FOREIGN KEY FK_3B4B167DC62133AC');
        $this->addSql('ALTER TABLE card_import_state DROP FOREIGN KEY FK_5EFBD3304ACC9A20');
        $this->addSql('ALTER TABLE card_picture DROP FOREIGN KEY FK_41C1C5FF4ACC9A20');
        $this->addSql('ALTER TABLE card_print DROP FOREIGN KEY FK_2DE28DA04ACC9A20');
        $this->addSql('ALTER TABLE card_print DROP FOREIGN KEY FK_2DE28DA010FB0D18');
        $this->addSql('ALTER TABLE card_print DROP FOREIGN KEY FK_2DE28DA0F3747573');
        $this->addSql('ALTER TABLE card_text_history DROP FOREIGN KEY FK_1326F1714ACC9A20');
        $this->addSql('ALTER TABLE card_translation DROP FOREIGN KEY FK_53BD1AF54ACC9A20');
        $this->addSql('ALTER TABLE category_sub_category DROP FOREIGN KEY FK_6634D40A12469DE2');
        $this->addSql('ALTER TABLE category_sub_category DROP FOREIGN KEY FK_6634D40AF7BFE87C');
        $this->addSql('ALTER TABLE deck DROP FOREIGN KEY FK_4FAC3637A76ED395');
        $this->addSql('ALTER TABLE deck DROP FOREIGN KEY FK_4FAC3637EE45BDBF');
        $this->addSql('ALTER TABLE deck_card DROP FOREIGN KEY FK_2AF3DCED111948DC');
        $this->addSql('ALTER TABLE deck_card DROP FOREIGN KEY FK_2AF3DCED4ACC9A20');
        $this->addSql('ALTER TABLE deck_card DROP FOREIGN KEY FK_2AF3DCEDEE45BDBF');
        $this->addSql('ALTER TABLE user_token DROP FOREIGN KEY FK_BDF55A63A76ED395');
        $this->addSql('ALTER TABLE user_tracking DROP FOREIGN KEY FK_48F1861CA76ED395');
        $this->addSql('DROP TABLE archetype');
        $this->addSql('DROP TABLE card');
        $this->addSql('DROP TABLE card_sub_type');
        $this->addSql('DROP TABLE card_archetype');
        $this->addSql('DROP TABLE card_link_arrow');
        $this->addSql('DROP TABLE card_format');
        $this->addSql('DROP TABLE card_attribute');
        $this->addSql('DROP TABLE card_collection');
        $this->addSql('DROP TABLE card_collection_item');
        $this->addSql('DROP TABLE card_import_state');
        $this->addSql('DROP TABLE card_picture');
        $this->addSql('DROP TABLE card_print');
        $this->addSql('DROP TABLE card_text_history');
        $this->addSql('DROP TABLE card_translation');
        $this->addSql('DROP TABLE category');
        $this->addSql('DROP TABLE category_sub_category');
        $this->addSql('DROP TABLE country');
        $this->addSql('DROP TABLE database_ygo');
        $this->addSql('DROP TABLE deck');
        $this->addSql('DROP TABLE deck_card');
        $this->addSql('DROP TABLE format');
        $this->addSql('DROP TABLE link_arrow');
        $this->addSql('DROP TABLE maxmind_version');
        $this->addSql('DROP TABLE rarity');
        $this->addSql('DROP TABLE `set`');
        $this->addSql('DROP TABLE sub_category');
        $this->addSql('DROP TABLE sub_type');
        $this->addSql('DROP TABLE type');
        $this->addSql('DROP TABLE user');
        $this->addSql('DROP TABLE user_token');
        $this->addSql('DROP TABLE user_tracking');
    }
}
