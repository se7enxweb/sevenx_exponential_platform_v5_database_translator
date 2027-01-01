<?php
/**
 * Statements of Exponential and what the Platform's database gets. Run: php tests/sql_rewriter_test.php
 */

require_once dirname( __DIR__ ) . '/classes/sql_rewriter.php';

$cases = array(
    // The tables for the languages from the 63rd on have the same columns in both databases
    "SELECT language_id, COUNT(*) AS count FROM exp_class_translation WHERE contentclass_version = 0 GROUP BY language_id"
        => null,
    "DELETE FROM exp_class_translation WHERE contentclass_id = 1 AND contentclass_version = 0"
        => null,
    "INSERT INTO exp_class_translation ( contentclass_id, contentclass_version, language_id, name ) VALUES ( 1, 0, 1000000001, 'contentclass_id' )"
        => null,
    "CREATE TABLE exp_class_translation ( contentclass_id int NOT NULL, contentclass_version int NOT NULL, PRIMARY KEY ( contentclass_id, contentclass_version ) )"
        => null,
    "SELECT `contentclass_id` FROM `exp_class_translation` WHERE `exp_class_translation`.`contentclass_version` = 0"
        => null,
    "INSERT INTO exp_content_translation ( contentobject_id, version, language_id, is_edited ) VALUES ( 1, 2, 1000000001, 1 )"
        => null,
    "SELECT value FROM ezsite_data WHERE name = 'exp-extra-languages'"
        => "SELECT value FROM ibexa_site_data WHERE name = 'exp-extra-languages'",

    // Next to a renamed table, only the columns of the renamed one change
    "SELECT exp_class_translation.name FROM exp_class_translation, ezcontentclass WHERE exp_class_translation.contentclass_id = ezcontentclass.id AND exp_class_translation.contentclass_version = ezcontentclass.version"
        => "SELECT exp_class_translation.name FROM exp_class_translation, ibexa_content_type WHERE exp_class_translation.contentclass_id = ibexa_content_type.id AND exp_class_translation.contentclass_version = ibexa_content_type.status",
    "SELECT t.name, c.version FROM ezcontentclass c LEFT JOIN exp_class_translation AS t ON t.contentclass_id = c.id AND t.contentclass_version = c.version"
        => "SELECT t.name, c.status FROM ibexa_content_type c LEFT JOIN exp_class_translation AS t ON t.contentclass_id = c.id AND t.contentclass_version = c.status",
    "SELECT n.contentclass_id, t.contentclass_id FROM ezcontentclass_name n INNER JOIN exp_class_translation t ON t.contentclass_id = n.contentclass_id AND t.contentclass_version = n.contentclass_version"
        => "SELECT n.content_type_id, t.contentclass_id FROM ibexa_content_type_name n INNER JOIN exp_class_translation t ON t.contentclass_id = n.content_type_id AND t.contentclass_version = n.content_type_status",
    "SELECT id FROM ezcontentclass WHERE version = 0 AND id IN ( SELECT contentclass_id FROM exp_class_translation WHERE contentclass_version = 0 )"
        => "SELECT id FROM ibexa_content_type WHERE status = 0 AND id IN ( SELECT contentclass_id FROM exp_class_translation WHERE contentclass_version = 0 )",
    "SELECT contentclass_id FROM ezcontentobject WHERE contentclass_id IN ( SELECT contentclass_id FROM exp_class_translation ) OR contentclass_id = 3"
        => "SELECT content_type_id FROM ibexa_content WHERE content_type_id IN ( SELECT contentclass_id FROM exp_class_translation ) OR content_type_id = 3",
    "INSERT INTO exp_class_translation ( contentclass_id, contentclass_version ) SELECT contentclass_id, contentclass_version FROM ezcontentclass_name"
        => "INSERT INTO exp_class_translation ( contentclass_id, contentclass_version ) SELECT content_type_id, content_type_status FROM ibexa_content_type_name",
    "SELECT contentclass_id FROM exp_class_translation UNION SELECT contentclass_id FROM ezcontentclass_name"
        => "SELECT contentclass_id FROM exp_class_translation UNION SELECT content_type_id FROM ibexa_content_type_name",
    "SELECT COALESCE( ( SELECT a.name FROM exp_class_translation a WHERE a.contentclass_id = ezcontentclass.id AND NOT EXISTS ( SELECT 1 FROM exp_class_translation b WHERE b.contentclass_id = a.contentclass_id AND b.contentclass_version = ezcontentclass.version ) ), '' ) FROM ezcontentclass WHERE ezcontentclass.version = 0"
        => "SELECT COALESCE( ( SELECT a.name FROM exp_class_translation a WHERE a.contentclass_id = ibexa_content_type.id AND NOT EXISTS ( SELECT 1 FROM exp_class_translation b WHERE b.contentclass_id = a.contentclass_id AND b.contentclass_version = ibexa_content_type.status ) ), '' ) FROM ibexa_content_type WHERE ibexa_content_type.status = 0",
    "SELECT v.version FROM exp_content_translation v INNER JOIN ezcontentobject o ON o.id = v.contentobject_id INNER JOIN ezcontentclass c ON c.id = o.contentclass_id AND c.version = 0"
        => "SELECT v.version FROM exp_content_translation v INNER JOIN ibexa_content o ON o.id = v.contentobject_id INNER JOIN ibexa_content_type c ON c.id = o.content_type_id AND c.status = 0",

    // Statements without these tables are rewritten as before
    "SELECT contentclass_id FROM ezcontentclass_name WHERE contentclass_version = 0"
        => "SELECT content_type_id FROM ibexa_content_type_name WHERE content_type_status = 0",
    "SELECT * FROM ezcontentclass WHERE version = 1 AND identifier = 'version'"
        => "SELECT * FROM ibexa_content_type WHERE status = 1 AND identifier = 'version'",

    // 'ezbinaryfile' and 'ezgmaplocation' name a table and a datatype: with the column of the datatypes it is the datatype
    "INSERT INTO ezcontentobject_attribute ( id, version, data_type_string ) VALUES ( 7, 1, 'ezbinaryfile' )"
        => "INSERT INTO ibexa_content_field ( id, version, data_type_string ) VALUES ( 7, 1, 'ibexa_binaryfile' )",
    "UPDATE ezcontentobject_attribute SET data_type_string='ezgmaplocation', data_text='' WHERE id = 7 AND version = 2"
        => "UPDATE ibexa_content_field SET data_type_string='ibexa_gmap_location', data_text='' WHERE id = 7 AND version = 2",
    "SELECT id FROM ezcontentclass_attribute WHERE version = 0 AND data_type_string IN ( 'ezbinaryfile', 'ezgmaplocation', 'ezmedia', 'ezstring' )"
        => "SELECT id FROM ibexa_content_type_field_definition WHERE status = 0 AND data_type_string IN ( 'ibexa_binaryfile', 'ibexa_gmap_location', 'ibexa_media', 'ibexa_string' )",
    "SELECT filename FROM ezbinaryfile WHERE contentobject_attribute_id = 7"
        => "SELECT filename FROM ibexa_binary_file WHERE contentobject_attribute_id = 7",
    "SHOW TABLES LIKE 'ezbinaryfile'"
        => "SHOW TABLES LIKE 'ibexa_binary_file'",
    "SELECT name FROM sqlite_master WHERE type = 'table' AND name = 'ezgmaplocation'"
        => "SELECT name FROM sqlite_master WHERE type = 'table' AND name = 'ibexa_map_location'",
);

$failures = 0;
foreach ( $cases as $sql => $expected )
{
    $expected = $expected ?? $sql;
    $actual = QueryTranslatorSQLRewriter::rewriteSQL( $sql );
    if ( $actual !== $expected )
    {
        ++$failures;
        echo "FAIL\n  statement: $sql\n  expected:  $expected\n  actual:    $actual\n";
    }
}

// arrayQuery() can return one column only. The rows have a renamed one under its new name.
$columns = array( 'contentclass_id' => true, 'contentclassattribute_id' => true, 'contentclass_version' => true, 'version' => true, 'id' => false );
foreach ( $columns as $column => $isTaken )
{
    $params = array( 'column' => $column, 'limit' => 5 );
    $taken = QueryTranslatorSQLRewriter::takeRenamedColumn( $params );
    if ( $taken !== ( $isTaken ? $column : null ) || isset( $params['column'] ) === $isTaken || $params['limit'] !== 5 )
    {
        ++$failures;
        echo "FAIL\n  column: $column\n";
    }
}

echo count( $cases ), ' statements, ', count( $columns ), ' columns, ', $failures, " failures\n";
exit( $failures ? 1 : 0 );
