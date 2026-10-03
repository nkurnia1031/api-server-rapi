<?php

namespace app;

use app\Fungsi;
use app\DB;
use \ParagonIE\EasyDB\EasyStatement;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Color;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Abstract Controller Class
 * 
 * Base controller providing common functionality for CRUD operations,
 * data filtering, pagination, and export capabilities.
 * 
 * @package app
 */
abstract class Controller
{
    /*
    |--------------------------------------------------------------------------
    | Configuration Properties
    |--------------------------------------------------------------------------
    */
    
    /** @var string Page title */
    protected $judul;
    
    /** @var string Controller link/identifier */
    protected $Link;
    
    /** @var string Icon class for the page */
    protected $Icon = 'fas fa-fw fa-home';
    
    /** @var string Main model class name */
    protected $mainModel;

    /*
    |--------------------------------------------------------------------------
    | Filter & Query Properties
    |--------------------------------------------------------------------------
    */
    
    /** @var array Allowed fields for WHERE clauses */
    protected $allowedWhere;
    
    /** @var array Fields to display as select filters */
    protected $selectFilter;
    
    /** @var array Custom WHERE conditions for select filters */
    protected $selectWhere = [];
    
    /** @var string Fulltext search columns */
    protected $fulltext;

    /*
    |--------------------------------------------------------------------------
    | Sorting Properties
    |--------------------------------------------------------------------------
    */
    
    /** @var string Default sort column */
    protected $SortBy = 'id';
    
    /** @var string Default sort direction */
    protected $SortWith = 'DESC';
    
    /** @var array Valid sort orders */
    private const ALLOWED_SORT_ORDERS = ['ASC', 'DESC'];

    /*
    |--------------------------------------------------------------------------
    | Data Formatting Properties
    |--------------------------------------------------------------------------
    */
    
    /** @var array Fields to strip non-numeric characters */
    protected $hapusHuruf;
    
    /** @var array Fields to format as currency */
    protected $formatUang;
    
    /** @var array File upload field names */
    protected $files;

    /*
    |--------------------------------------------------------------------------
    | Field Exclusion Properties
    |--------------------------------------------------------------------------
    */
    
    /** @var array Fields to exclude from general display */
    protected $except;
    
    /** @var array Fields to exclude from forms */
    protected $exceptForm = [];
    
    /** @var array Fields to exclude from Excel export */
    protected $exceptExcel = [];
    
    /** @var array Additional data to pass to views */
    protected $tambahan = [];

    /*
    |--------------------------------------------------------------------------
    | Request/Session Properties
    |--------------------------------------------------------------------------
    */
    
    /** @var mixed Current request object */
    protected $Request;
    
    /** @var mixed Current session object */
    protected $Session;

    /*
    |--------------------------------------------------------------------------
    | Getter & Setter Methods
    |--------------------------------------------------------------------------
    */

    /**
     * Set the page title
     */
    public function SetJudul($judul)
    {
        $this->judul = $judul;
    }

    /**
     * Get the page title
     */
    public function GetJudul()
    {
        return $this->judul;
    }

    /**
     * Get database connection
     */
    public function GetDB()
    {
        return DB::con();
    }

    /**
     * Read a configuration value from the loaded dotenv repository first.
     * Host-level environment variables remain a fallback for production.
     */
    protected function configValue(string $name, string $default = ''): string
    {
        $value = $_ENV[$name] ?? $_SERVER[$name] ?? getenv($name);
        if ($value === false || $value === null) {
            return $default;
        }

        $value = trim((string) $value);
        return $value === '' ? $default : $value;
    }

    protected function configFlag(string $name, bool $default = false): bool
    {
        $value = strtolower($this->configValue($name, $default ? 'true' : 'false'));
        return in_array($value, ['1', 'true', 'yes', 'on'], true);
    }

    /**
     * Keep the client response safe by default while preserving the exact
     * internal exception in the PHP error log for diagnosis.
     */
    protected function reportException(string $context, \Throwable $error, array $details = []): string
    {
        $log = array_merge([
            'exception' => get_class($error),
            'message' => $error->getMessage(),
            'file' => $error->getFile(),
            'line' => $error->getLine(),
        ], $details);

        if ($error->getPrevious()) {
            $log['previous'] = [
                'exception' => get_class($error->getPrevious()),
                'message' => $error->getPrevious()->getMessage(),
                'file' => $error->getPrevious()->getFile(),
                'line' => $error->getPrevious()->getLine(),
            ];
        }

        error_log($context . ': ' . json_encode($log, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

        return $this->configFlag('API_DEBUG_ERRORS')
            ? $error->getMessage()
            : '';
    }

    /**
     * Set allowed WHERE fields
     */
    public function SetAllowedWhere($allowedWhere)
    {
        $this->allowedWhere = $allowedWhere;
    }

    /**
     * Get allowed WHERE fields
     */
    public function GetAllowedWhere()
    {
        return $this->allowedWhere;
    }

    /*
    |--------------------------------------------------------------------------
    | View Configuration Methods
    |--------------------------------------------------------------------------
    */

    /**
     * Prepare base data for index view
     */
    public function SetIndex($Request, $Session)
    {
        return [
            'judul'  => $this->judul,
            'induk'  => 'Master',
            'path'   => "Pages.{$this->Link}.Index",
            'link'   => $this->Link,
            'icon'   => $this->Icon,
        ];
    }

    /**
     * Render the index page
     */
    public function Index($Request, $Session, $blade)
    {
        $data = $this->SetIndex($Request, $Session);
        
        return $blade->run($data['path'], [
            'data'    => $data,
            'Request' => $Request,
            'Session' => $Session
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Filter Methods
    |--------------------------------------------------------------------------
    */

    /**
     * Hook to add custom filters
     */
    public function tambahFilter($filter)
    {
        return $filter;
    }

    /**
     * Hook to modify filters before output
     */
    public function setFilter($filter)
    {
        return $filter;
    }

    /**
     * Prepare filter configuration with data from database
     */
    public function prepareFilter($fields, $db, $tb)
    {
        $filter = $fields->only($this->allowedWhere)->toArray();
        $filter = $this->tambahFilter($filter);

        foreach ($this->selectFilter as $fieldName) {
            $tableName = $filter[$fieldName]->tb ?? $tb;
            $whereClause = $this->selectWhere[$fieldName] ?? null;

            $filter[$fieldName]->type = 'select';
            $filter[$fieldName]->isi = $this->fetchFilterOptions($db, $fieldName, $tableName, $whereClause);
        }

        return $filter;
    }

    /**
     * Fetch distinct options for a filter field
     */
    private function fetchFilterOptions($db, $fieldName, $tableName, $whereClause)
    {
        $sql = "SELECT DISTINCT {$fieldName} FROM {$tableName} {$whereClause} ORDER BY {$fieldName} ASC";
        $results = $db->run($sql);

        return collect($results)
            ->map(fn($item) => ['key' => $item->$fieldName, 'label' => $item->$fieldName])
            ->toArray();
    }

    /**
     * Build WHERE statement from filter values
     */
    private function buildFilterWhere($filter, $request, $where)
    {
        foreach ($filter as $field) {
            if (!array_key_exists($field->name, $request) || $request[$field->name] === null || $request[$field->name] === '') {
                continue;
            }

            $value = $request[$field->name];
            $column = "{$field->tb}.{$field->name}";

            switch ($field->type) {
                case 'date':
                case 'datetime-local':
                    $where = $this->addDateRangeCondition($where, $column, $value);
                    break;
                default:
                    $values = is_array($value) ? $value : [$value];
                    $values = array_values(array_filter($values, fn($item) => $item !== null && $item !== ''));

                    if (!empty($values)) {
                        $where->in("{$column} IN (?*)", $values);
                    }
                    break;
            }
        }

        return $where;
    }

    /**
     * Add date range condition to WHERE statement
     */
    private function addDateRangeCondition($where, $column, $value)
    {
        $dates = explode(' - ', $value);
        if (count($dates) !== 2) {
            return $where;
        }

        $start = \DateTime::createFromFormat('!d/m/Y', trim($dates[0]));
        $end = \DateTime::createFromFormat('!d/m/Y', trim($dates[1]));
        if (!$start || !$end || $start > $end) {
            return $where;
        }

        $startDate = $start->format('Y-m-d H:i:s');
        $endDate = (clone $end)->modify('+1 day')->format('Y-m-d H:i:s');

        $where->with("{$column} >= ? AND {$column} < ?", $startDate, $endDate);

        return $where;
    }

    /*
    |--------------------------------------------------------------------------
    | Model Hook Methods
    |--------------------------------------------------------------------------
    */

    /**
     * Hook to modify model before query execution
     */
    public function setModelBefore($model)
    {
        return $model;
    }

    /**
     * Hook to modify model/data after query execution
     */
    public function setModelAfter($model)
    {
        return $model;
    }

    /**
     * Hook to modify data before Excel export
     */
    public function setModelForExcel($data)
    {
        return $data;
    }

    /**
     * Hook to define the exact columns exposed by an Excel export.
     */
    public function setExportFields($fields)
    {
        return $fields;
    }

    /*
    |--------------------------------------------------------------------------
    | API Methods
    |--------------------------------------------------------------------------
    */

    /**
     * Handle API request for index data
     */
    public function IndexApi($Request, $Session, $blade)
    {
        $this->Request = $Request;
        $this->Session = $Session;

        // Initialize model and request defaults
        $model = new $this->mainModel;
        $requestData = $this->initializeRequestDefaults($Request);
        
        // Prepare fields and filters
        $model->fields = collect($model->fields);
        $filter = $this->prepareFilter($model->fields, $model->getDB(), $model->getTable());

        // Build query statements
        $pagination = $this->normalizePagination($requestData);
        $where = $this->buildQueryStatements($model, $filter, $requestData, $pagination);
        
        // Execute query with hooks
        $model->setStatement($where['main']);
        $model->setStatementAfter($where['after']);
        $model = $this->setModelBefore($model);
        $total = $model->countByStatement($model->getStatement());
        $model->all();
        $model = $this->setModelAfter($model);

        // Prepare output
        $output = $this->prepareApiOutput($model, $filter, $requestData, $pagination, $total);

        // Handle export or return JSON
        $this->handleApiResponse($output, $blade);
    }

    /**
     * Initialize request with default values
     */
    private function initializeRequestDefaults($Request)
    {
        $defaults = [
            'q'        => '',
            'SortBy'   => $this->SortBy,
            'SortWith' => $this->SortWith,
            'page'     => '1',
            'limit'    => '1000'
        ];

        if (!empty($Request)) {
            foreach ($Request as $key => $value) {
                $defaults[$key] = $value;
            }
        }

        // Validate sort order
        if (!in_array($defaults['SortWith'], self::ALLOWED_SORT_ORDERS)) {
            $defaults['SortWith'] = 'DESC';
        }

        return $defaults;
    }

    /**
     * Normalize page and limit input for API list responses.
     */
    private function normalizePagination($request)
    {
        $page = filter_var($request['page'] ?? 1, FILTER_VALIDATE_INT);
        $page = $page === false ? 1 : max(1, $page);

        $rawLimit = strtolower(trim((string) ($request['limit'] ?? 1000)));
        $isAll = $rawLimit === 'all';
        $maxAllLimit = 5000;

        if ($isAll) {
            return [
                'page' => 1,
                'limit' => 'all',
                'sqlLimit' => $maxAllLimit,
                'offset' => 0,
                'allLimitedTo' => $maxAllLimit,
            ];
        }

        $limit = filter_var($rawLimit, FILTER_VALIDATE_INT);
        $limit = $limit === false ? 1000 : $limit;
        $limit = max(1, min($limit, 1000));

        return [
            'page' => $page,
            'limit' => $limit,
            'sqlLimit' => $limit,
            'offset' => ($page - 1) * $limit,
            'allLimitedTo' => null,
        ];
    }

    /**
     * Build main and after WHERE statements
     */
    private function buildQueryStatements($model, $filter, $request, $pagination)
    {
        $where = EasyStatement::open()->setEmptyInStatementsAllowed(true);
        $afterWhere = EasyStatement::open()->setEmptyInStatementsAllowed(true);

        // Add fulltext search
        if (!empty($request['q'])) {
            $where->with("MATCH({$this->fulltext}) AGAINST (? IN BOOLEAN MODE)", $request['q']);
        }

        // Add filter conditions
        $where = $this->buildFilterWhere($filter, $request, $where);

        // Add sorting and pagination
        $sortColumn = $model->getDB()->escapeIdentifier($request['SortBy']);
        $afterWhere->with(
            "ORDER BY {$model->getTable()}.{$sortColumn} {$request['SortWith']} LIMIT ? OFFSET ?",
            $pagination['sqlLimit'],
            $pagination['offset']
        );

        return ['main' => $where, 'after' => $afterWhere];
    }

    /**
     * Prepare API response output
     */
    private function prepareApiOutput($model, $filter, $request, $pagination, $total)
    {
        $exceptForm = !empty($this->exceptForm) ? $this->exceptForm : $this->except;
        
        $filter = $this->setFilter($filter);
        $filter = array_values($filter);

        $fields = $model->fields->except($exceptForm);
        $fields->transform(function ($item) {
            unset($item->tb);
            return $item;
        });

        $limit = $pagination['limit'];
        $totalPages = $limit === 'all' ? 1 : max(1, (int) ceil($total / max(1, (int) $limit)));

        return [
            'fields'   => $fields->values(),
            'data'     => $model->data,
            'meta'     => [
                'page'         => $pagination['page'],
                'limit'        => $limit,
                'total'        => $total,
                'totalPages'   => $totalPages,
                'offset'       => $pagination['offset'],
                'allLimitedTo' => $pagination['allLimitedTo'],
            ],
            'filter'   => $filter,
            'primary'  => $model->primary,
            'request'  => $request,
            'tambahan' => $this->tambahan
        ];
    }

    /**
     * Handle API response (JSON, Excel, or Print)
     */
    private function handleApiResponse($output, $blade)
    {
        $currentPage = $GLOBALS['hal'] ?? '';

        if ($currentPage === "{$this->Link}-XLSX") {
            $this->exportXLSX($output);
            die();
        }

        if ($currentPage === "{$this->Link}-Cetak") {
            $this->Cetak($output, $blade);
            die();
        }

        header('Content-Type: application/json');
        echo json_encode(['status' => true, 'data' => $output]);
    }

    /*
    |--------------------------------------------------------------------------
    | Print/Export Methods
    |--------------------------------------------------------------------------
    */

    /**
     * Hook to adjust fields for print view
     */
    public function penyesuaianFieldCetak($data)
    {
        return $data;
    }

    /**
     * Rename request values to labels for display
     */
    public function renameRequest($data)
    {
        $filters = collect($data['filter'])->keyBy('name');

        foreach ($data['request'] as $name => $values) {
            if (!isset($filters[$name]) || empty($filters[$name]->isi)) {
                continue;
            }

            $labelMap = collect($filters[$name]->isi)->keyBy('key')->map->label;
            $data['request'][$name] = collect($values)
                ->map(fn($v) => $labelMap[$v] ?? $v)
                ->values()
                ->all();
        }

        return $data['request'];
    }

    /**
     * Render print view
     */
    public function Cetak( $data, $blade)
    {
        $viewData = [
            'judul'     => $this->judul,
            'path'      => "Pages.{$this->Link}.Cetak",
            'icon'      => 'fas fa-fw fa-home',
            'tglExport' => date('d/m/Y H:i:s')
        ];

        $data = array_merge($data, $viewData);
        $data = $this->penyesuaianFieldCetak($data);
        $data = $this->applyFilterValues($data);

        echo $blade->run($data['path'], ['data' => $data]);
    }

    /**
     * Apply filter values for display
     */
    private function applyFilterValues($data)
    {
        foreach ($data['filter'] as $index => $filter) {
            $value = $data['request'][$filter->name] ?? '-';
            $data['filter'][$index]->val = is_array($value) ? implode(', ', $value) : $value;
        }

        return $data;
    }

    /**
     * Export data to Excel file
     */
    public function exportXLSX($data)
    {
        $data['fields'] = $this->setExportFields($data['fields']->whereNotIn('name', $this->exceptExcel));

        $spreadsheet = new Spreadsheet();
        $temporaryPath = tempnam(sys_get_temp_dir(), 'rapi-export-');
        if ($temporaryPath === false) {
            throw new \RuntimeException('Tidak dapat menyiapkan file export sementara.');
        }

        try {
            $headers = $data['fields']->pluck('label')->toArray();
            $processedData = $this->setModelForExcel($data['data']);
            $rows = [];

            foreach ($processedData as $row) {
                $rows[] = array_map(
                    fn($value) => $this->normalizeExcelValue($value),
                    $this->extractRowValues($row, $data['fields'])
                );
            }

            $metadata = [
                ['Tanggal Export', date('d/m/Y H:i:s')],
            ];

            foreach ($data['filter'] as $filter) {
                $value = $data['request'][$filter->name] ?? '-';
                $metadata[] = [$filter->label, is_array($value) ? implode(', ', $value) : $value];
            }

            $metadata[] = ['Pencarian', $data['request']['q'] ?? '-'];
            $metadata[] = ['Urut Berdasarkan', $data['request']['SortBy'] ?? '-'];
            $metadata[] = ['Urut Dengan', $data['request']['SortWith'] ?? '-'];
            $metadata[] = ['Limit Data', $data['request']['limit'] ?? '-'];

            $sheet = $spreadsheet->getActiveSheet();
            $sheet->setTitle($this->safeExcelSheetTitle($this->judul));
            $this->writeStyledExcelTable($sheet, "Export Data {$this->judul}", $headers, $rows, $metadata);

            $filename = preg_replace('/[^a-zA-Z0-9_-]+/', '-', strtolower($this->Link))
                . '-' . date('Ymd-His') . '.xlsx';
            $writer = new Xlsx($spreadsheet);
            $writer->setPreCalculateFormulas(false);
            $writer->save($temporaryPath);

            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Cache-Control: no-store, no-cache, must-revalidate');
            header('Pragma: no-cache');
            header('Content-Length: ' . (string) filesize($temporaryPath));
            readfile($temporaryPath);
        } finally {
            if (is_file($temporaryPath)) {
                @unlink($temporaryPath);
            }

            $spreadsheet->disconnectWorksheets();
        }
    }

    protected function writeStyledExcelTable(
        Worksheet $sheet,
        string $title,
        array $headers,
        array $rows,
        array $metadata = []
    ): int {
        $columnCount = max(1, count($headers));
        $lastColumn = Coordinate::stringFromColumnIndex($columnCount);
        $sheet->setShowGridlines(false);
        $sheet->getTabColor()->setRGB('0B6B4F');
        $sheet->setCellValue('A1', $title);
        $sheet->mergeCells("A1:{$lastColumn}1");
        $sheet->getRowDimension(1)->setRowHeight(32);
        $sheet->getStyle("A1:{$lastColumn}1")->applyFromArray([
            'font' => [
                'bold' => true,
                'color' => ['argb' => Color::COLOR_WHITE],
                'size' => 18,
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['argb' => '0B6B4F'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_LEFT,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ]);

        $metadataRow = 2;
        foreach ($metadata as $item) {
            $label = $this->normalizeExcelValue($item[0] ?? '');
            $value = $this->normalizeExcelValue($item[1] ?? '');
            $sheet->fromArray([[$label, $value]], null, "A{$metadataRow}");
            $sheet->getStyle("A{$metadataRow}")->getFont()->setBold(true);
            $sheet->getStyle("A{$metadataRow}:B{$metadataRow}")->applyFromArray([
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['argb' => 'E8F3EE'],
                ],
                'borders' => [
                    'bottom' => [
                        'borderStyle' => Border::BORDER_HAIR,
                        'color' => ['argb' => 'C9DDD3'],
                    ],
                ],
            ]);
            $metadataRow++;
        }

        $headerRow = $metadataRow + 1;
        $sheet->fromArray([array_map(fn($value) => $this->normalizeExcelValue($value), $headers)], null, "A{$headerRow}");
        $sheet->getRowDimension($headerRow)->setRowHeight(38);
        $sheet->getStyle("A{$headerRow}:{$lastColumn}{$headerRow}")->applyFromArray([
            'font' => [
                'bold' => true,
                'color' => ['argb' => Color::COLOR_WHITE],
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['argb' => '167C5A'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_LEFT,
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['argb' => 'C9DDD3'],
                ],
            ],
        ]);

        $dataStartRow = $headerRow + 1;
        if (count($rows) > 0) {
            $normalizedRows = array_map(
                fn($row) => array_map(fn($value) => $this->normalizeExcelValue($value), $row),
                $rows
            );
            $sheet->fromArray($normalizedRows, null, "A{$dataStartRow}");
        }

        $lastRow = max($headerRow, $headerRow + count($rows));
        if (count($rows) > 0) {
            $sheet->getStyle("A{$dataStartRow}:{$lastColumn}{$lastRow}")->applyFromArray([
                'alignment' => [
                    'vertical' => Alignment::VERTICAL_TOP,
                    'wrapText' => true,
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['argb' => 'D7E5DE'],
                    ],
                ],
            ]);
        }

        for ($rowNumber = $dataStartRow; $rowNumber <= $lastRow; $rowNumber++) {
            if (($rowNumber - $dataStartRow) % 2 === 1) {
                $sheet->getStyle("A{$rowNumber}:{$lastColumn}{$rowNumber}")->getFill()
                    ->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()->setARGB('F5FAF7');
            }
            $sheet->getRowDimension($rowNumber)->setRowHeight(30);
        }

        $sheet->setAutoFilter("A{$headerRow}:{$lastColumn}{$lastRow}");
        $sheet->freezePane("A{$dataStartRow}");
        $sheet->getPageSetup()
            ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
            ->setFitToWidth(1)
            ->setFitToHeight(0);
        $sheet->getPageMargins()->setTop(0.35)->setRight(0.25)->setLeft(0.25)->setBottom(0.35);
        foreach ($headers as $index => $header) {
            $column = Coordinate::stringFromColumnIndex($index + 1);
            $length = mb_strlen((string) $header);
            foreach ($rows as $row) {
                $length = max($length, min(42, mb_strlen((string) ($row[$index] ?? ''))));
            }
            $sheet->getColumnDimension($column)->setWidth(min(42, max(14, $length + 2)));
        }

        $sheet->setSelectedCell('A1');

        return $headerRow;
    }

    protected function safeExcelSheetTitle(string $title): string
    {
        $title = preg_replace('/[\\\/\?\*\[\]:]/', '-', $title) ?: 'Sheet';
        return mb_substr($title, 0, 31);
    }

    protected function normalizeExcelValue($value)
    {
        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d H:i:s');
        }

        if (is_array($value) || is_object($value)) {
            return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR);
        }

        if ($value === null) {
            return '';
        }

        $value = (string) $value;
        if ($value !== '' && preg_match('/^[=+\-@]/', $value) && !is_numeric($value)) {
            return "'{$value}";
        }

        return $value;
    }

    /**
     * Extract values from a data row for Excel
     */
    private function extractRowValues($row, $fields)
    {
        $values = [];

        foreach ($fields as $field) {
            $name = $field->name;
            $value = $row->$name ?? '';

            // Format currency
            if (in_array($name, $this->formatUang)) {
                $value = !empty($value) ? "Rp " . number_format($value) : '-';
            }

            // Format file URLs
            if (in_array($name, $this->files)) {
                $value = !empty($value) ? $GLOBALS['baseURL'] . "upload/" . $value : '-';
            }

            $values[] = $value;
        }

        return $values;
    }

    /*
    |--------------------------------------------------------------------------
    | CRUD Methods
    |--------------------------------------------------------------------------
    */

    /**
     * Hook to modify input before processing
     */
    public function penambahanInput($Request)
    {
        return $Request;
    }

    /**
     * Main CRUD handler
     */
    public function CRUD($Request, $Session, $blade)
    {
        if (($Session['admin']->role ?? null) === 'viewer') {
            header('Content-Type: application/json');
            http_response_code(403);
            echo json_encode([
                'status' => false,
                'data' => [
                    'msg' => 'Akun viewer hanya memiliki akses baca.',
                ],
            ]);
            return;
        }

        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'POST');
        if ($method === 'POST' && isset($Request->update)) {
            $method = 'PUT';
            $_SERVER['REQUEST_METHOD'] = 'PUT';
        }

        if (!in_array($method, ['POST', 'PUT', 'DELETE'], true)) {
            $this->respondCrudError('Method CRUD tidak didukung.', 405);
            return;
        }

        $Request = $this->normalizeCrudRequest($Request);
        $requestError = $this->validateCrudRequest($Request, $method);
        if ($requestError !== null) {
            $this->respondCrudError($requestError, 422);
            return;
        }

        $model = new $this->mainModel;
        $Request = $this->preprocessRequest($Request);
        
        $output = ['msg' => ''];
        $status = $this->processFileUploads($Request, $output);
        $responseStatus = $status ? 200 : 422;

        $model->getDB()->beginTransaction();

        try {
            $output = $this->executeCrudOperation($model, $Request, $output, $status);
            $this->logOperation($model, $Request, $status ? 'Normal' : 'Error', $status ? null : $output['msg']);
            $model->getDB()->commit();
        } catch (\Exception $e) {
            $model->getDB()->rollBack();
            $status = false;
            $responseStatus = $e instanceof \InvalidArgumentException || $e instanceof \RuntimeException ? 422 : 500;
            $output['msg'] = $e->getMessage();
            $this->logOperation($model, $Request, 'Error', $e->getMessage());
        }

        header('Content-Type: application/json');
        http_response_code($status ? 200 : $responseStatus);
        echo json_encode(['status' => $status, 'data' => $output]);
    }

    /**
     * Normalize legacy CRUD envelopes before validation and processing.
     */
    private function normalizeCrudRequest($Request)
    {
        if (!is_object($Request)) {
            $Request = (object) [];
        }

        if (isset($Request->input) && is_string($Request->input)) {
            $decoded = json_decode($Request->input);
            if (json_last_error() === JSON_ERROR_NONE && is_object($decoded)) {
                $Request->input = $decoded;
            }
        }

        if (isset($Request->input) && is_array($Request->input)) {
            $Request->input = (object) $Request->input;
        }

        if (!isset($Request->key) || !is_scalar($Request->key) || trim((string) $Request->key) === '') {
            $legacyKey = $Request->id ?? null;
            if ((!is_scalar($legacyKey) || trim((string) $legacyKey) === '') && is_object($Request->input)) {
                $legacyKey = $Request->input->id ?? null;
            }

            if (is_scalar($legacyKey) && trim((string) $legacyKey) !== '') {
                $Request->key = trim((string) $legacyKey);
            }
        } elseif (is_scalar($Request->key)) {
            $Request->key = trim((string) $Request->key);
        }

        return $Request;
    }

    /**
     * Validate the common CRUD envelope before constructing a model or opening
     * a transaction. This keeps malformed requests from becoming false
     * successes and avoids PHP warnings from missing key/input properties.
     */
    private function validateCrudRequest($Request, $method)
    {
        if (!in_array($method, ['POST', 'PUT', 'DELETE'], true)) {
            return null;
        }

        if ($method === 'DELETE') {
            if (!isset($Request->key) || !is_scalar($Request->key) || trim((string) $Request->key) === '') {
                return 'Field key wajib diisi untuk menghapus data.';
            }

            return null;
        }

        if (!isset($Request->input) || !is_object($Request->input)) {
            return 'Payload input wajib berupa object.';
        }

        if (count(get_object_vars($Request->input)) === 0) {
            return 'Payload input tidak boleh kosong.';
        }

        if ($method === 'PUT') {
            if (!isset($Request->key) || !is_scalar($Request->key) || trim((string) $Request->key) === '') {
                return 'Field key wajib diisi untuk memperbarui data.';
            }

            if (isset($Request->input->id) && (string) $Request->input->id !== (string) $Request->key) {
                return 'Field key dan input.id harus merujuk data yang sama.';
            }
        }

        return null;
    }

    private function respondCrudError($message, $statusCode = 422)
    {
        header('Content-Type: application/json');
        http_response_code($statusCode);
        echo json_encode([
            'status' => false,
            'data' => [
                'msg' => $message,
            ],
        ]);
    }

    /**
     * Preprocess request data (formatting, password hashing)
     */
    private function preprocessRequest($Request)
    {
        $Request = $this->penambahanInput($Request);

        // Strip non-numeric characters
        foreach ($this->hapusHuruf as $field) {
            if (isset($Request->input->$field)) {
                $Request->input->$field = Fungsi::HapusHuruf($Request->input->$field);
            }
        }

        // Remove currency formatting
        foreach ($this->formatUang as $field) {
            if (isset($Request->input->$field)) {
                $Request->input->$field = Fungsi::removeCurrencyFormat($Request->input->$field);
            }
        }

        // Hash password
        if (!empty($Request->input->password)) {
            $Request->input->password = password_hash($Request->input->password, PASSWORD_DEFAULT);
        } elseif (isset($Request->input->password)) {
            unset($Request->input->password);
        }

        return $Request;
    }

    /**
     * Process file uploads
     */
    private function processFileUploads($Request, &$output)
    {
        $status = true;

        foreach ($this->files as $field) {
            if (empty($_FILES['input']['name'][$field])) {
                continue;
            }

            $result = Fungsi::upload($_FILES['input'], $field);
            
            if ($result->status) {
                $Request->input->$field = $result->nama;
            } else {
                $status = false;
                $output['msg'] .= $result->error . "\n";
            }
        }

        return $status;
    }

    /**
     * Execute the appropriate CRUD operation
     */
    private function executeCrudOperation($model, $Request, $output, $status)
    {
        if (!$status) {
            return $output;
        }

        switch ($_SERVER['REQUEST_METHOD']) {
            case 'PUT':
                return $this->update($model, $Request, $output);
            case 'DELETE':
                return $this->hapus($model, $Request, $output);
            case 'POST':
                return $this->insert($model, $Request, $output);
            default:
                return $output;
        }
    }

    /**
     * Log CRUD operation
     */
    private function logOperation($model, $Request, $type, $errorMessage = null)
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'POST';
        $actionLabels = [
            'PUT'    => 'Update Data',
            'DELETE' => 'Menghapus Data',
            'POST'   => 'Menambahkan Data'
        ];

        try {
            $payload = [
                'request' => $this->sanitizeLogPayload($Request),
            ];

            if ($errorMessage !== null && $errorMessage !== '') {
                $payload['error'] = $errorMessage;
            }

            $model->getDB()->insert('log', [
                'tipe'       => $type,
                'entitas'    => $model->getTable(),
                'aksi'       => $actionLabels[$method] ?? $method,
                'tambahan'   => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR),
                'idAnggota'  => $_SESSION['admin']->id ?? null,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            // Logging must never block the main CRUD operation.
        }
    }

    /**
     * Remove sensitive and oversized values before writing logs
     */
    private function sanitizeLogPayload($value, $depth = 0)
    {
        if ($depth > 4) {
            return '[depth-limit]';
        }

        if (is_object($value)) {
            $value = get_object_vars($value);
        }

        if (is_array($value)) {
            $clean = [];
            foreach ($value as $key => $item) {
                if (preg_match('/password|token|jwt|authorization/i', (string) $key)) {
                    $clean[$key] = '[filtered]';
                    continue;
                }

                $clean[$key] = $this->sanitizeLogPayload($item, $depth + 1);
            }

            return $clean;
        }

        if (is_string($value) && strlen($value) > 2000) {
            return substr($value, 0, 2000) . '... [truncated]';
        }

        return $value;
    }

    /**
     * Update existing record
     */
    public function update($model, $Request, $output)
    {
        $where = EasyStatement::open()->with("{$model->getTable()}.{$model->primary} = ?", $Request->key);
        $model->setStatement($where);
        $model->all();

        if ($model->data->isEmpty()) {
            throw new \RuntimeException('Data yang akan diperbarui tidak ditemukan.');
        }

        $Request->cek = json_decode(json_encode($model->data->first()), true);
        $Request = $this->BeforeUpdate($model, $Request);
        
        $affected = $model->upData($Request, [$model->primary => $Request->key]);
        $this->afterUpdate($model, $Request, $Request->key);

        $model->all();
        $model = $this->setModelAfter($model);
        
        $output['msg'] .= "Data Berhasil Update";
        $output['affected'] = (int) $affected;
        $output['filter'] = array_values($this->prepareFilter(collect($model->fields), $model->getDB(), $model->getTable()));
        $output['data'] = $model->data->first();

        return $output;
    }

    /**
     * Delete record
     */
    public function hapus($model, $Request, $output)
    {
        $where = EasyStatement::open()->with("{$model->getTable()}.{$model->primary} = ?", $Request->key);
        $model->setStatement($where);
        $model->all();

        $deletedData = $model->data->first();
        if ($deletedData === null) {
            throw new \RuntimeException('Data yang akan dihapus tidak ditemukan.');
        }

        $deleted = $model->delData([$model->primary => $Request->key]);
        if ((int) $deleted < 1) {
            throw new \RuntimeException('Data tidak berhasil dihapus.');
        }
        $this->afterDelete($deletedData, $model);

        $output['affected'] = (int) $deleted;
        $output['filter'] = array_values($this->prepareFilter(collect($model->fields), $model->getDB(), $model->getTable()));
        $output['msg'] .= "Data berhasil dihapus";

        return $output;
    }

    /**
     * Insert new record
     */
    public function insert($model, $Request, $output)
    {
        $Request = $this->BeforeInsert($model, $Request);
        $id = $model->addData($Request);
        $this->afterInsert($model, $Request, $id);

        $where = EasyStatement::open()->with("{$model->getTable()}.{$model->primary} = ?", $id);
        $model->setStatement($where);
        $model->all();
        $model = $this->setModelAfter($model);

        $output['msg'] .= "Data Berhasil ditambahkan";
        $output['filter'] = array_values($this->prepareFilter(collect($model->fields), $model->getDB(), $model->getTable()));
        $output['data'] = $model->data->first();

        return $output;
    }

    /*
    |--------------------------------------------------------------------------
    | CRUD Hook Methods
    |--------------------------------------------------------------------------
    */

    /**
     * Hook called after insert
     */
    public function afterInsert($model, $Request, $id) {}

    /**
     * Hook called before insert
     */
    public function BeforeInsert($model, $Request)
    {
        return $Request;
    }

    /**
     * Hook called before update
     */
    public function BeforeUpdate($model, $Request)
    {
        return $Request;
    }

    /**
     * Hook called after update
     */
    public function afterUpdate($model, $Request, $id) {}

    /**
     * Hook called after delete
     */
    public function afterDelete($data, $model) {}
}
