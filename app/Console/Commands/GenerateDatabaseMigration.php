<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class GenerateDatabaseMigration extends Command
{
    protected $signature = 'db:generate-migration
                            {--file=database/migrations/generated_database_structure.php}';

    protected $description = 'Generate a single Laravel migration containing the complete database structure without data';

    public function handle()
    {
        $database = DB::getDatabaseName();

        $this->info("Reading database: {$database}");
        $this->newLine();

        $tables = DB::select("
            SELECT
                TABLE_NAME,
                TABLE_COMMENT
            FROM information_schema.TABLES
            WHERE TABLE_SCHEMA = ?
              AND TABLE_TYPE = 'BASE TABLE'
            ORDER BY TABLE_NAME
        ", [$database]);

        if (empty($tables)) {
            $this->error("No tables found in database: {$database}");
            return 1;
        }

        $migration = "<?php\n\n";

        $migration .= "use Illuminate\\Database\\Migrations\\Migration;\n";
        $migration .= "use Illuminate\\Database\\Schema\\Blueprint;\n";
        $migration .= "use Illuminate\\Support\\Facades\\DB;\n";
        $migration .= "use Illuminate\\Support\\Facades\\Schema;\n\n";

        $migration .= "class GeneratedDatabaseStructure extends Migration\n";
        $migration .= "{\n";

        /*
        |--------------------------------------------------------------------------
        | UP
        |--------------------------------------------------------------------------
        */

        $migration .= "    public function up()\n";
        $migration .= "    {\n";

        $migration .= "        Schema::disableForeignKeyConstraints();\n\n";

        foreach ($tables as $table) {

            $tableName = $table->TABLE_NAME;

            $this->info("Processing table: {$tableName}");

            /*
            |--------------------------------------------------------------------------
            | Get Columns
            |--------------------------------------------------------------------------
            */

            $columns = DB::select("
                SELECT
                    COLUMN_NAME,
                    COLUMN_TYPE,
                    IS_NULLABLE,
                    COLUMN_DEFAULT,
                    EXTRA,
                    COLUMN_KEY,
                    CHARACTER_SET_NAME,
                    COLLATION_NAME,
                    COLUMN_COMMENT,
                    ORDINAL_POSITION
                FROM information_schema.COLUMNS
                WHERE TABLE_SCHEMA = ?
                  AND TABLE_NAME = ?
                ORDER BY ORDINAL_POSITION
            ", [$database, $tableName]);

            /*
            |--------------------------------------------------------------------------
            | Column Names
            |--------------------------------------------------------------------------
            */

            $columnNames = array_map(function ($column) {
                return $column->COLUMN_NAME;
            }, $columns);

            /*
            |--------------------------------------------------------------------------
            | Detect timestamps
            |--------------------------------------------------------------------------
            */

            $hasCreatedAt = in_array('created_at', $columnNames);
            $hasUpdatedAt = in_array('updated_at', $columnNames);

            $useTimestamps = $hasCreatedAt && $hasUpdatedAt;

            /*
            |--------------------------------------------------------------------------
            | Detect soft deletes
            |--------------------------------------------------------------------------
            */

            $hasDeletedAt = in_array('deleted_at', $columnNames);

            /*
            |--------------------------------------------------------------------------
            | Detect polymorphic relationships
            |--------------------------------------------------------------------------
            |
            | Examples:
            |
            | commentable_id + commentable_type
            | owner_id       + owner_type
            | model_id       + model_type
            |
            |--------------------------------------------------------------------------
            */

            $morphs = [];

            foreach ($columnNames as $columnName) {

                if (substr($columnName, -5) !== '_type') {
                    continue;
                }

                $prefix = substr(
                    $columnName,
                    0,
                    -5
                );

                $idColumn = $prefix . '_id';

                if (in_array($idColumn, $columnNames)) {

                    $typeColumn = $this->getColumn(
                        $columns,
                        $columnName
                    );

                    $idColumnData = $this->getColumn(
                        $columns,
                        $idColumn
                    );

                    $morphs[$prefix] = [
                        'type' => $typeColumn,
                        'id' => $idColumnData,
                    ];
                }
            }

            /*
            |--------------------------------------------------------------------------
            | Create Table
            |--------------------------------------------------------------------------
            */

            $migration .= "\n";

            $migration .= "        Schema::create('"
                . $this->escape($tableName)
                . "', function (Blueprint \$table) {\n";

            /*
            |--------------------------------------------------------------------------
            | Columns
            |--------------------------------------------------------------------------
            */

            foreach ($columns as $column) {

                $columnName = $column->COLUMN_NAME;

                /*
                |--------------------------------------------------------------------------
                | Skip timestamps
                |--------------------------------------------------------------------------
                */

                if (
                    $useTimestamps &&
                    in_array(
                        $columnName,
                        ['created_at', 'updated_at']
                    )
                ) {
                    continue;
                }

                /*
                |--------------------------------------------------------------------------
                | Skip soft delete
                |--------------------------------------------------------------------------
                */

                if (
                    $hasDeletedAt &&
                    $columnName === 'deleted_at'
                ) {
                    continue;
                }

                /*
                |--------------------------------------------------------------------------
                | Skip polymorphic columns
                |--------------------------------------------------------------------------
                |
                | They will be generated using:
                |
                | $table->morphs('xxx');
                |
                |--------------------------------------------------------------------------
                */

                if ($this->isMorphColumn($columnName, $morphs)) {
                    continue;
                }

                $line = "            ";

                $columnType = strtolower(
                    $column->COLUMN_TYPE
                );

                /*
                |--------------------------------------------------------------------------
                | BIGINT AUTO INCREMENT PRIMARY KEY
                |--------------------------------------------------------------------------
                */

                if (
                    $columnName === 'id' &&
                    preg_match('/^bigint/', $columnType) &&
                    strpos(
                        $columnType,
                        'unsigned'
                    ) !== false &&
                    strpos(
                        strtolower($column->EXTRA),
                        'auto_increment'
                    ) !== false
                ) {
                    $line .= "\$table->bigIncrements('id')";

                /*
                |--------------------------------------------------------------------------
                | INT AUTO INCREMENT PRIMARY KEY
                |--------------------------------------------------------------------------
                */

                } elseif (
                    $columnName === 'id' &&
                    preg_match('/^int/', $columnType) &&
                    strpos(
                        $columnType,
                        'unsigned'
                    ) !== false &&
                    strpos(
                        strtolower($column->EXTRA),
                        'auto_increment'
                    ) !== false
                ) {
                    $line .= "\$table->increments('id')";

                /*
                |--------------------------------------------------------------------------
                | BIGINT
                |--------------------------------------------------------------------------
                */

                } elseif (
                    preg_match(
                        '/^bigint/',
                        $columnType
                    )
                ) {

                    $line .= "\$table->bigInteger('"
                        . $this->escape($columnName)
                        . "')";

                /*
                |--------------------------------------------------------------------------
                | INT
                |--------------------------------------------------------------------------
                */

                } elseif (
                    preg_match(
                        '/^int/',
                        $columnType
                    )
                ) {

                    $line .= "\$table->integer('"
                        . $this->escape($columnName)
                        . "')";

                /*
                |--------------------------------------------------------------------------
                | MEDIUMINT
                |--------------------------------------------------------------------------
                */

                } elseif (
                    preg_match(
                        '/^mediumint/',
                        $columnType
                    )
                ) {

                    $line .= "\$table->mediumInteger('"
                        . $this->escape($columnName)
                        . "')";

                /*
                |--------------------------------------------------------------------------
                | SMALLINT
                |--------------------------------------------------------------------------
                */

                } elseif (
                    preg_match(
                        '/^smallint/',
                        $columnType
                    )
                ) {

                    $line .= "\$table->smallInteger('"
                        . $this->escape($columnName)
                        . "')";

                /*
                |--------------------------------------------------------------------------
                | TINYINT(1)
                |--------------------------------------------------------------------------
                */

                } elseif (
                    preg_match(
                        '/^tinyint\(1\)/',
                        $columnType
                    )
                ) {

                    $line .= "\$table->boolean('"
                        . $this->escape($columnName)
                        . "')";

                /*
                |--------------------------------------------------------------------------
                | TINYINT
                |--------------------------------------------------------------------------
                */

                } elseif (
                    preg_match(
                        '/^tinyint/',
                        $columnType
                    )
                ) {

                    $line .= "\$table->tinyInteger('"
                        . $this->escape($columnName)
                        . "')";

                /*
                |--------------------------------------------------------------------------
                | DECIMAL
                |--------------------------------------------------------------------------
                */

                } elseif (
                    preg_match(
                        '/^decimal\((\d+),(\d+)\)/',
                        $columnType,
                        $matches
                    )
                ) {

                    $line .= "\$table->decimal('"
                        . $this->escape($columnName)
                        . "', "
                        . $matches[1]
                        . ", "
                        . $matches[2]
                        . ")";

                /*
                |--------------------------------------------------------------------------
                | NUMERIC
                |--------------------------------------------------------------------------
                */

                } elseif (
                    preg_match(
                        '/^numeric\((\d+),(\d+)\)/',
                        $columnType,
                        $matches
                    )
                ) {

                    $line .= "\$table->decimal('"
                        . $this->escape($columnName)
                        . "', "
                        . $matches[1]
                        . ", "
                        . $matches[2]
                        . ")";

                /*
                |--------------------------------------------------------------------------
                | DOUBLE
                |--------------------------------------------------------------------------
                */

                } elseif (
                    strpos(
                        $columnType,
                        'double'
                    ) === 0
                ) {

                    $line .= "\$table->double('"
                        . $this->escape($columnName)
                        . "')";

                /*
                |--------------------------------------------------------------------------
                | FLOAT
                |--------------------------------------------------------------------------
                */

                } elseif (
                    strpos(
                        $columnType,
                        'float'
                    ) === 0
                ) {

                    $line .= "\$table->float('"
                        . $this->escape($columnName)
                        . "')";

                /*
                |--------------------------------------------------------------------------
                | VARCHAR
                |--------------------------------------------------------------------------
                */

                } elseif (
                    preg_match(
                        '/^varchar\((\d+)\)/',
                        $columnType,
                        $matches
                    )
                ) {

                    $line .= "\$table->string('"
                        . $this->escape($columnName)
                        . "', "
                        . $matches[1]
                        . ")";

                /*
                |--------------------------------------------------------------------------
                | CHAR
                |--------------------------------------------------------------------------
                */

                } elseif (
                    preg_match(
                        '/^char\((\d+)\)/',
                        $columnType,
                        $matches
                    )
                ) {

                    $line .= "\$table->char('"
                        . $this->escape($columnName)
                        . "', "
                        . $matches[1]
                        . ")";

                /*
                |--------------------------------------------------------------------------
                | TINYTEXT
                |--------------------------------------------------------------------------
                */

                } elseif (
                    $columnType === 'tinytext'
                ) {

                    $line .= "\$table->tinyText('"
                        . $this->escape($columnName)
                        . "')";

                /*
                |--------------------------------------------------------------------------
                | TEXT
                |--------------------------------------------------------------------------
                */

                } elseif (
                    $columnType === 'text'
                ) {

                    $line .= "\$table->text('"
                        . $this->escape($columnName)
                        . "')";

                /*
                |--------------------------------------------------------------------------
                | MEDIUMTEXT
                |--------------------------------------------------------------------------
                */

                } elseif (
                    $columnType === 'mediumtext'
                ) {

                    $line .= "\$table->mediumText('"
                        . $this->escape($columnName)
                        . "')";

                /*
                |--------------------------------------------------------------------------
                | LONGTEXT
                |--------------------------------------------------------------------------
                */

                } elseif (
                    $columnType === 'longtext'
                ) {

                    $line .= "\$table->longText('"
                        . $this->escape($columnName)
                        . "')";

                /*
                |--------------------------------------------------------------------------
                | DATE
                |--------------------------------------------------------------------------
                */

                } elseif (
                    $columnType === 'date'
                ) {

                    $line .= "\$table->date('"
                        . $this->escape($columnName)
                        . "')";

                /*
                |--------------------------------------------------------------------------
                | DATETIME
                |--------------------------------------------------------------------------
                */

                } elseif (
                    strpos(
                        $columnType,
                        'datetime'
                    ) === 0
                ) {

                    $line .= "\$table->dateTime('"
                        . $this->escape($columnName)
                        . "')";

                /*
                |--------------------------------------------------------------------------
                | TIMESTAMP
                |--------------------------------------------------------------------------
                */

                } elseif (
                    strpos(
                        $columnType,
                        'timestamp'
                    ) === 0
                ) {

                    $line .= "\$table->timestamp('"
                        . $this->escape($columnName)
                        . "')";

                /*
                |--------------------------------------------------------------------------
                | TIME
                |--------------------------------------------------------------------------
                */

                } elseif (
                    $columnType === 'time'
                ) {

                    $line .= "\$table->time('"
                        . $this->escape($columnName)
                        . "')";

                /*
                |--------------------------------------------------------------------------
                | YEAR
                |--------------------------------------------------------------------------
                */

                } elseif (
                    $columnType === 'year'
                ) {

                    $line .= "\$table->year('"
                        . $this->escape($columnName)
                        . "')";

                /*
                |--------------------------------------------------------------------------
                | JSON
                |--------------------------------------------------------------------------
                */

                } elseif (
                    $columnType === 'json'
                ) {

                    $line .= "\$table->json('"
                        . $this->escape($columnName)
                        . "')";

                /*
                |--------------------------------------------------------------------------
                | ENUM
                |--------------------------------------------------------------------------
                */

                } elseif (
                    preg_match(
                        '/^enum\((.*)\)$/',
                        $columnType,
                        $matches
                    )
                ) {

                    $enumValues =
                        $this->parseEnumValues(
                            $matches[1]
                        );

                    $line .= "\$table->enum('"
                        . $this->escape($columnName)
                        . "', ["
                        . implode(
                            ', ',
                            $enumValues
                        )
                        . "])";

                /*
                |--------------------------------------------------------------------------
                | BINARY / BLOB
                |--------------------------------------------------------------------------
                */

                } elseif (
                    in_array(
                        $columnType,
                        [
                            'blob',
                            'tinyblob',
                            'mediumblob',
                            'longblob'
                        ]
                    )
                ) {

                    $line .= "\$table->binary('"
                        . $this->escape($columnName)
                        . "')";

                /*
                |--------------------------------------------------------------------------
                | FALLBACK
                |--------------------------------------------------------------------------
                */

                } else {

                    $line .= "\$table->string('"
                        . $this->escape($columnName)
                        . "')";
                }

                /*
                |--------------------------------------------------------------------------
                | UNSIGNED
                |--------------------------------------------------------------------------
                */

                if (
                    strpos(
                        $columnType,
                        'unsigned'
                    ) !== false &&
                    strpos(
                        $line,
                        'Increments'
                    ) === false &&
                    strpos(
                        $line,
                        'increments'
                    ) === false
                ) {
                    $line .= "->unsigned()";
                }

                /*
                |--------------------------------------------------------------------------
                | NULLABLE
                |--------------------------------------------------------------------------
                */

                if (
                    $column->IS_NULLABLE === 'YES'
                ) {
                    $line .= "->nullable()";
                }

                /*
                |--------------------------------------------------------------------------
                | DEFAULT
                |--------------------------------------------------------------------------
                |
                | DEFAULT NULL is ignored.
                |--------------------------------------------------------------------------
                */

                if (
                    $column->COLUMN_DEFAULT !== null &&
                    strtoupper(
                        (string) $column->COLUMN_DEFAULT
                    ) !== 'NULL'
                ) {

                    $default =
                        $column->COLUMN_DEFAULT;

                    if (
                        is_numeric($default)
                    ) {

                        $line .= "->default("
                            . $default
                            . ")";

                    } elseif (
                        strtolower(
                            (string) $default
                        ) === 'current_timestamp' ||
                        strtolower(
                            (string) $default
                        ) === 'current_timestamp()'
                    ) {

                        $line .= "->useCurrent()";

                    } else {

                        $line .= "->default('"
                            . $this->escape($default)
                            . "')";
                    }
                }

                /*
                |--------------------------------------------------------------------------
                | AUTO INCREMENT
                |--------------------------------------------------------------------------
                */

                if (
                    strpos(
                        strtolower($column->EXTRA),
                        'auto_increment'
                    ) !== false &&
                    strpos(
                        $line,
                        'Increments'
                    ) === false &&
                    strpos(
                        $line,
                        'increments'
                    ) === false
                ) {
                    $line .= "->autoIncrement()";
                }

                /*
                |--------------------------------------------------------------------------
                | COLUMN COMMENT
                |--------------------------------------------------------------------------
                */

                if (
                    !empty($column->COLUMN_COMMENT)
                ) {

                    $line .= "->comment('"
                        . $this->escape(
                            $column->COLUMN_COMMENT
                        )
                        . "')";
                }

                $line .= ";\n";

                $migration .= $line;
            }

            /*
            |--------------------------------------------------------------------------
            | Laravel timestamps()
            |--------------------------------------------------------------------------
            */

            if ($useTimestamps) {
                $migration .=
                    "            \$table->timestamps();\n";
            }

            /*
            |--------------------------------------------------------------------------
            | Laravel softDeletes()
            |--------------------------------------------------------------------------
            */

            if ($hasDeletedAt) {
                $migration .=
                    "            \$table->softDeletes();\n";
            }

            /*
            |--------------------------------------------------------------------------
            | Laravel morphs()
            |--------------------------------------------------------------------------
            */

            foreach ($morphs as $morphName => $morph) {

                $idNullable =
                    $morph['id']->IS_NULLABLE === 'YES';

                $typeNullable =
                    $morph['type']->IS_NULLABLE === 'YES';

                /*
                |--------------------------------------------------------------------------
                | If either side is nullable, use nullableMorphs()
                |--------------------------------------------------------------------------
                */

                if (
                    $idNullable ||
                    $typeNullable
                ) {

                    $migration .=
                        "            \$table->nullableMorphs('"
                        . $this->escape($morphName)
                        . "');\n";

                } else {

                    $migration .=
                        "            \$table->morphs('"
                        . $this->escape($morphName)
                        . "');\n";
                }
            }

            /*
            |--------------------------------------------------------------------------
            | PRIMARY KEY
            |--------------------------------------------------------------------------
            */

            $primaryColumns = DB::select("
                SELECT COLUMN_NAME
                FROM information_schema.KEY_COLUMN_USAGE
                WHERE TABLE_SCHEMA = ?
                  AND TABLE_NAME = ?
                  AND CONSTRAINT_NAME = 'PRIMARY'
                ORDER BY ORDINAL_POSITION
            ", [
                $database,
                $tableName
            ]);

            if (!empty($primaryColumns)) {

                $primaryNames =
                    array_map(
                        function ($column) {
                            return "'"
                                . $this->escape(
                                    $column->COLUMN_NAME
                                )
                                . "'";
                        },
                        $primaryColumns
                    );

                $isStandardIdPrimary =
                    count($primaryColumns) === 1 &&
                    $primaryColumns[0]->COLUMN_NAME === 'id' &&
                    $this->columnIsAutoIncrement(
                        $columns,
                        'id'
                    );

                if (!$isStandardIdPrimary) {

                    $migration .=
                        "            \$table->primary(["
                        . implode(
                            ', ',
                            $primaryNames
                        )
                        . "]);\n";
                }
            }

            /*
            |--------------------------------------------------------------------------
            | INDEXES
            |--------------------------------------------------------------------------
            */

            $indexes = DB::select("
                SELECT
                    INDEX_NAME,
                    NON_UNIQUE,
                    SEQ_IN_INDEX,
                    COLUMN_NAME,
                    INDEX_TYPE
                FROM information_schema.STATISTICS
                WHERE TABLE_SCHEMA = ?
                  AND TABLE_NAME = ?
                  AND INDEX_NAME != 'PRIMARY'
                ORDER BY INDEX_NAME, SEQ_IN_INDEX
            ", [
                $database,
                $tableName
            ]);

            $groupedIndexes = [];

            foreach ($indexes as $index) {

                if (
                    !isset(
                        $groupedIndexes[
                            $index->INDEX_NAME
                        ]
                    )
                ) {

                    $groupedIndexes[
                        $index->INDEX_NAME
                    ] = [
                        'unique' =>
                            ((int) $index->NON_UNIQUE === 0),
                        'type' =>
                            strtoupper(
                                $index->INDEX_TYPE
                            ),
                        'columns' => [],
                    ];
                }

                $groupedIndexes[
                    $index->INDEX_NAME
                ]['columns'][] =
                    $index->COLUMN_NAME;
            }

            foreach (
                $groupedIndexes as $indexName => $index
            ) {

                /*
                |--------------------------------------------------------------------------
                | Skip indexes created by morphs()
                |--------------------------------------------------------------------------
                |
                | morphs() already creates an index.
                |--------------------------------------------------------------------------
                */

                $morphIndexColumns = [];

                foreach ($morphs as $morphName => $morph) {

                    $morphIndexColumns[] = [
                        $morphName . '_type',
                        $morphName . '_id',
                    ];
                }

                $isMorphIndex = false;

                foreach (
                    $morphIndexColumns as $morphIndex
                ) {

                    if (
                        $index['columns'] ===
                        $morphIndex
                    ) {
                        $isMorphIndex = true;
                        break;
                    }
                }

                if ($isMorphIndex) {
                    continue;
                }

                /*
                |--------------------------------------------------------------------------
                | Skip FULLTEXT / SPATIAL
                |--------------------------------------------------------------------------
                */

                if (
                    in_array(
                        $index['type'],
                        [
                            'FULLTEXT',
                            'SPATIAL'
                        ]
                    )
                ) {
                    continue;
                }

                $indexColumns =
                    array_map(
                        function ($column) {
                            return "'"
                                . $this->escape($column)
                                . "'";
                        },
                        $index['columns']
                    );

                $indexArray =
                    "["
                    . implode(
                        ', ',
                        $indexColumns
                    )
                    . "]";

                if ($index['unique']) {

                    $migration .=
                        "            \$table->unique("
                        . $indexArray
                        . ", '"
                        . $this->escape($indexName)
                        . "');\n";

                } else {

                    $migration .=
                        "            \$table->index("
                        . $indexArray
                        . ", '"
                        . $this->escape($indexName)
                        . "');\n";
                }
            }

            /*
            |--------------------------------------------------------------------------
            | FOREIGN KEYS
            |--------------------------------------------------------------------------
            */

            $foreignKeys = DB::select("
                SELECT
                    kcu.CONSTRAINT_NAME,
                    kcu.COLUMN_NAME,
                    kcu.REFERENCED_TABLE_NAME,
                    kcu.REFERENCED_COLUMN_NAME,
                    rc.UPDATE_RULE,
                    rc.DELETE_RULE
                FROM information_schema.KEY_COLUMN_USAGE kcu
                LEFT JOIN information_schema.REFERENTIAL_CONSTRAINTS rc
                    ON rc.CONSTRAINT_SCHEMA =
                        kcu.CONSTRAINT_SCHEMA
                    AND rc.CONSTRAINT_NAME =
                        kcu.CONSTRAINT_NAME
                    AND rc.TABLE_NAME =
                        kcu.TABLE_NAME
                WHERE kcu.TABLE_SCHEMA = ?
                  AND kcu.TABLE_NAME = ?
                  AND kcu.REFERENCED_TABLE_NAME IS NOT NULL
                ORDER BY
                    kcu.CONSTRAINT_NAME,
                    kcu.ORDINAL_POSITION
            ", [
                $database,
                $tableName
            ]);

            $groupedForeignKeys = [];

            foreach (
                $foreignKeys as $foreignKey
            ) {

                if (
                    !isset(
                        $groupedForeignKeys[
                            $foreignKey->CONSTRAINT_NAME
                        ]
                    )
                ) {

                    $groupedForeignKeys[
                        $foreignKey->CONSTRAINT_NAME
                    ] = [
                        'columns' => [],
                        'referenced_table' =>
                            $foreignKey
                                ->REFERENCED_TABLE_NAME,
                        'referenced_columns' => [],
                        'on_update' =>
                            $foreignKey->UPDATE_RULE,
                        'on_delete' =>
                            $foreignKey->DELETE_RULE,
                    ];
                }

                $groupedForeignKeys[
                    $foreignKey->CONSTRAINT_NAME
                ]['columns'][] =
                    $foreignKey->COLUMN_NAME;

                $groupedForeignKeys[
                    $foreignKey->CONSTRAINT_NAME
                ]['referenced_columns'][] =
                    $foreignKey
                        ->REFERENCED_COLUMN_NAME;
            }

            foreach (
                $groupedForeignKeys as $foreignKeyName =>
                $foreignKey
            ) {

                $columnsSql =
                    "["
                    . implode(
                        ', ',
                        array_map(
                            function ($column) {
                                return "'"
                                    . $this->escape($column)
                                    . "'";
                            },
                            $foreignKey['columns']
                        )
                    )
                    . "]";

                $referencesSql =
                    "["
                    . implode(
                        ', ',
                        array_map(
                            function ($column) {
                                return "'"
                                    . $this->escape($column)
                                    . "'";
                            },
                            $foreignKey[
                                'referenced_columns'
                            ]
                        )
                    )
                    . "]";

                $migration .=
                    "            \$table->foreign("
                    . $columnsSql
                    . ")\n";

                $migration .=
                    "                ->references("
                    . $referencesSql
                    . ")\n";

                $migration .=
                    "                ->on('"
                    . $this->escape(
                        $foreignKey[
                            'referenced_table'
                        ]
                    )
                    . "')";

                /*
                |--------------------------------------------------------------------------
                | ON DELETE
                |--------------------------------------------------------------------------
                */

                if (
                    !empty(
                        $foreignKey['on_delete']
                    ) &&
                    strtoupper(
                        $foreignKey['on_delete']
                    ) !== 'RESTRICT'
                ) {

                    $migration .=
                        "\n                ->onDelete('"
                        . $this->escape(
                            strtolower(
                                $foreignKey['on_delete']
                            )
                        )
                        . "')";
                }

                /*
                |--------------------------------------------------------------------------
                | ON UPDATE
                |--------------------------------------------------------------------------
                */

                if (
                    !empty(
                        $foreignKey['on_update']
                    ) &&
                    strtoupper(
                        $foreignKey['on_update']
                    ) !== 'RESTRICT'
                ) {

                    $migration .=
                        "\n                ->onUpdate('"
                        . $this->escape(
                            strtolower(
                                $foreignKey['on_update']
                            )
                        )
                        . "')";
                }

                $migration .= ";\n";
            }

            /*
            |--------------------------------------------------------------------------
            | TABLE COMMENT
            |--------------------------------------------------------------------------
            */

            if (
                !empty($table->TABLE_COMMENT)
            ) {

                $migration .= "\n";

                $migration .=
                    "        DB::statement(\"ALTER TABLE `"
                    . $this->escape($tableName)
                    . "` COMMENT = '"
                    . $this->escape(
                        $table->TABLE_COMMENT
                    )
                    . "'\");\n";
            }

            $migration .=
                "        });\n";
        }

        /*
        |--------------------------------------------------------------------------
        | Enable Foreign Keys
        |--------------------------------------------------------------------------
        */

        $migration .= "\n";
        $migration .=
            "        Schema::enableForeignKeyConstraints();\n";

        $migration .= "    }\n\n";

        /*
        |--------------------------------------------------------------------------
        | DOWN
        |--------------------------------------------------------------------------
        */

        $migration .=
            "    public function down()\n";
        $migration .=
            "    {\n";

        $migration .=
            "        Schema::disableForeignKeyConstraints();\n\n";

        /*
        |--------------------------------------------------------------------------
        | Reverse Table Order
        |--------------------------------------------------------------------------
        */

        $reverseTables =
            array_reverse($tables);

        foreach (
            $reverseTables as $table
        ) {

            $migration .=
                "        Schema::dropIfExists('"
                . $this->escape(
                    $table->TABLE_NAME
                )
                . "');\n";
        }

        $migration .= "\n";

        $migration .=
            "        Schema::enableForeignKeyConstraints();\n";

        $migration .=
            "    }\n";

        $migration .= "}\n";

        /*
        |--------------------------------------------------------------------------
        | Save File
        |--------------------------------------------------------------------------
        */

        $file =
            base_path(
                $this->option('file')
            );

        $directory =
            dirname($file);

        if (!is_dir($directory)) {

            mkdir(
                $directory,
                0755,
                true
            );
        }

        file_put_contents(
            $file,
            $migration
        );

        $this->newLine();

        $this->info(
            "=============================================="
        );

        $this->info(
            "Database migration generated successfully."
        );

        $this->info(
            "=============================================="
        );

        $this->line(
            "Database : {$database}"
        );

        $this->line(
            "Tables   : " . count($tables)
        );

        $this->line(
            "File     : {$file}"
        );

        return 0;
    }

    /**
     * Determine whether a column belongs to a morph pair.
     */
    protected function isMorphColumn(
        $columnName,
        $morphs
    ) {
        foreach (
            $morphs as $morphName => $morph
        ) {

            if (
                $columnName ===
                $morphName . '_id' ||
                $columnName ===
                $morphName . '_type'
            ) {
                return true;
            }
        }

        return false;
    }

    /**
     * Get a specific column object.
     */
    protected function getColumn(
        $columns,
        $columnName
    ) {
        foreach (
            $columns as $column
        ) {

            if (
                $column->COLUMN_NAME ===
                $columnName
            ) {
                return $column;
            }
        }

        return null;
    }

    /**
     * Escape strings for generated PHP code.
     */
    protected function escape($value)
    {
        return str_replace(
            ["\\", "'"],
            ["\\\\", "\\'"],
            (string) $value
        );
    }

    /**
     * Parse MySQL ENUM values.
     */
    protected function parseEnumValues(
        $values
    ) {
        $result = [];

        preg_match_all(
            "/'((?:[^'\\\\]|\\\\.)*)'/",
            $values,
            $matches
        );

        foreach (
            $matches[1] as $value
        ) {

            $value = str_replace(
                ["\\'", "\\\\"],
                ["'", "\\"],
                $value
            );

            $result[] =
                "'" .
                $this->escape($value) .
                "'";
        }

        return $result;
    }

    /**
     * Check whether a column is auto increment.
     */
    protected function columnIsAutoIncrement(
        $columns,
        $columnName
    ) {
        foreach (
            $columns as $column
        ) {

            if (
                $column->COLUMN_NAME ===
                $columnName &&
                strpos(
                    strtolower(
                        $column->EXTRA
                    ),
                    'auto_increment'
                ) !== false
            ) {
                return true;
            }
        }

        return false;
    }
}