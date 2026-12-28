<?php
declare(strict_types=1);
namespace Webconsulting\T3ops\Links;

use TYPO3\CMS\Core\Domain\RecordFactory;
use TYPO3\CMS\Core\Schema\Field\FieldCollection;
use TYPO3\CMS\Core\Schema\{TcaSchemaFactory, VisibleSchemaFieldsCollector};

/** Keep the record type and translation rules. Editor permissions are checked separately at preview and apply. */
final readonly class VisibleFields extends VisibleSchemaFieldsCollector
{
    public function __construct(private TcaSchemaFactory $schemas, private RecordFactory $records)
    {
        parent::__construct($schemas, $records);
    }

    public function getFields(string $schemaName, array $row, array $exlcudeFieldNames = []): FieldCollection
    {
        $schema = $this->schemas->get($schemaName);
        $type = $this->records->createRawRecord($schemaName, $row)->getRecordType() ?? '';
        $fields = $schema->hasSubSchema($type) ? $schema->getSubSchema($type)->getFields() : $schema->getFields();
        $parent = $GLOBALS['TCA'][$schemaName]['ctrl']['transOrigPointerField'] ?? '';
        $visible = [];
        foreach ($fields as $name => $field) {
            $config = $field->getConfiguration();
            if (!empty($row[$parent]) && ($config['l10n_mode'] ?? '') === 'exclude'
                && !in_array('defaultAsReadonly', explode(',', $config['l10n_display'] ?? ''), true)) {
                continue;
            }
            if (!in_array($name, $exlcudeFieldNames, true)) {
                $visible[$name] = $field;
            }
        }
        return new FieldCollection($visible);
    }
}
