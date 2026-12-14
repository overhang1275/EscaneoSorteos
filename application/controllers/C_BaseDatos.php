<?php
defined('BASEPATH') or exit('No direct script access allowed');

class C_BaseDatos extends CI_Controller
{
    private $requiredFields = array('folios', 'boleto', 'cantidad', 'cartera', 'control');
    private $relatedTables = array('tb_repos', 'tb_errores', 'tb_salto_popup');
    private $maxCsvBytes = 52428800;
    private $maxCsvRows = 250000;

    public function __construct()
    {
        parent::__construct();
        if (!$this->session->userdata('login')) {
            redirect(app_url());
        }
    }

    public function index()
    {
        if (!$this->requireAdmin()) return;

        $token = $this->session->userdata('database_csrf');
        if (!$token) {
            $token = bin2hex(random_bytes(24));
            $this->session->set_userdata('database_csrf', $token);
        }

        $stageToken = $this->session->userdata('ticket_csv_stage');
        $stagePath = $this->stagePath($stageToken);
        $data = array(
            'active_nav' => 'database',
            'csrf_token' => $token,
            'backup_ready' => $this->backupIsReady(),
            'ticket_count' => $this->db->count_all('tb_tickets'),
            'stage_columns' => array(),
            'stage_mapping' => $this->session->userdata('ticket_csv_mapping') ?: array(),
            'stage_preview' => array(),
            'stage_rows' => 0,
            'stage_name' => $this->session->userdata('ticket_csv_name'),
            'message' => $this->session->flashdata('database_message'),
            'message_type' => $this->session->flashdata('database_message_type') ?: 'info'
        );

        if ($stagePath && is_file($stagePath)) {
            $csv = $this->inspectCsv($stagePath, 5);
            if ($csv['ok']) {
                $data['stage_columns'] = $csv['headers'];
                $data['stage_preview'] = $csv['preview'];
                $data['stage_rows'] = $csv['rows'];
            } else {
                $data['message'] = $csv['error'];
                $data['message_type'] = 'danger';
            }
        }

        $this->load->view('v_base_datos', $data);
    }

    public function downloadBackup()
    {
        if (!$this->requireAdmin()) return;
        if (!$this->validPostToken()) {
            show_error('Solicitud inválida. Recarga la página e inténtalo de nuevo.', 400);
            return;
        }

        $this->load->dbutil();
        $backup = $this->dbutil->backup(array(
            'format' => 'gzip',
            'filename' => 'respaldo_completo.sql.gz',
            'add_drop' => true,
            'add_insert' => true,
            'foreign_key_checks' => false
        ));
        if (!is_string($backup) || $backup === '') {
            $this->flashMessage('No se pudo generar el respaldo. No se habilitó la carga.', 'danger');
            redirect(app_url('BaseDatos'));
            return;
        }

        $this->session->set_userdata('ticket_csv_backup_ready', time());
        $filename = 'respaldo_completo_' . date('Ymd_His') . '.sql.gz';
        $this->output
            ->set_content_type('application/gzip')
            ->set_header('Content-Disposition: attachment; filename="' . $filename . '"')
            ->set_header('Content-Transfer-Encoding: binary')
            ->set_header('Cache-Control: no-store, no-cache, must-revalidate')
            ->set_output($backup);
    }

    public function previewCsv()
    {
        if (!$this->requireAdmin()) return;
        if (!$this->validPostToken()) {
            $this->flashMessage('Solicitud inválida. Recarga la página.', 'danger');
            redirect(app_url('BaseDatos'));
            return;
        }
        if (!$this->backupIsReady()) {
            $this->flashMessage('Descarga primero el respaldo completo de la base de datos.', 'warning');
            redirect(app_url('BaseDatos'));
            return;
        }

        if (empty($_FILES['ticket_csv']) || !isset($_FILES['ticket_csv']['error']) || $_FILES['ticket_csv']['error'] !== UPLOAD_ERR_OK) {
            $this->flashMessage('Selecciona un CSV válido para continuar.', 'danger');
            redirect(app_url('BaseDatos'));
            return;
        }
        $file = $_FILES['ticket_csv'];
        if (!is_uploaded_file($file['tmp_name']) || $file['size'] < 1 || $file['size'] > $this->maxCsvBytes) {
            $this->flashMessage('El CSV está vacío o supera el límite de 50 MB.', 'danger');
            redirect(app_url('BaseDatos'));
            return;
        }
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if ($extension !== 'csv') {
            $this->flashMessage('El archivo debe tener extensión .csv.', 'danger');
            redirect(app_url('BaseDatos'));
            return;
        }

        $token = bin2hex(random_bytes(24));
        $path = $this->stagePath($token);
        if (!$path || !move_uploaded_file($file['tmp_name'], $path)) {
            $this->flashMessage('No se pudo preparar el CSV.', 'danger');
            redirect(app_url('BaseDatos'));
            return;
        }
        @chmod($path, 0600);
        $csv = $this->inspectCsv($path, 5);
        if (!$csv['ok']) {
            @unlink($path);
            $this->flashMessage($csv['error'], 'danger');
            redirect(app_url('BaseDatos'));
            return;
        }

        $this->deleteCurrentStage();
        $this->session->set_userdata(array(
            'ticket_csv_stage' => $token,
            'ticket_csv_name' => basename($file['name']),
            'ticket_csv_mapping' => $this->suggestMapping($csv['headers'])
        ));
        redirect(app_url('BaseDatos'));
    }

    public function replaceTickets()
    {
        if (!$this->requireAdmin()) return;
        if (!$this->validPostToken()) {
            $this->flashMessage('Solicitud inválida. Recarga la página.', 'danger');
            redirect(app_url('BaseDatos'));
            return;
        }
        if (!$this->backupIsReady()) {
            $this->flashMessage('Descarga primero el respaldo completo de la base de datos.', 'warning');
            redirect(app_url('BaseDatos'));
            return;
        }

        $stageToken = $this->session->userdata('ticket_csv_stage');
        $path = $this->stagePath($stageToken);
        if (!$path || !is_file($path)) {
            $this->flashMessage('Vuelve a seleccionar el CSV; el archivo preparado ya no está disponible.', 'danger');
            redirect(app_url('BaseDatos'));
            return;
        }

        $mapping = array();
        $postedMapping = $this->input->post('mapping');
        $headers = $this->getCsvHeaders($path);
        if (!$headers['ok'] || !is_array($postedMapping)) {
            $this->flashMessage('No se pudieron leer los encabezados o el mapeo del CSV.', 'danger');
            redirect(app_url('BaseDatos'));
            return;
        }
        $usedIndexes = array();
        foreach ($this->requiredFields as $field) {
            $index = isset($postedMapping[$field]) && preg_match('/^[0-9]+$/D', (string) $postedMapping[$field])
                ? (int) $postedMapping[$field]
                : -1;
            if ($index < 0 || $index >= count($headers['headers']) || isset($usedIndexes[$index])) {
                $this->flashMessage('Asigna una columna distinta del CSV a cada campo obligatorio.', 'danger');
                redirect(app_url('BaseDatos'));
                return;
            }
            $usedIndexes[$index] = true;
            $mapping[$field] = $index;
        }
        $this->session->set_userdata('ticket_csv_mapping', $mapping);

        $validation = $this->validateCsvRows($path, $headers['delimiter'], count($headers['headers']), $mapping);
        if (!$validation['ok']) {
            $this->flashMessage($validation['error'], 'danger');
            redirect(app_url('BaseDatos'));
            return;
        }

        $requiredTables = array_merge(array('tb_tickets'), $this->relatedTables);
        $availableTables = $this->db->list_tables();
        foreach ($requiredTables as $table) {
            if (!in_array($table, $availableTables, true)) {
                $this->flashMessage('No se encontró la tabla requerida ' . $table . '; no se modificaron datos.', 'danger');
                redirect(app_url('BaseDatos'));
                return;
            }
        }

        $originalDbDebug = $this->db->db_debug;
        $this->db->db_debug = false;
        $modeResult = $this->db->query('SELECT @@SESSION.sql_mode AS sql_mode');
        if (!$modeResult) {
            $this->db->db_debug = $originalDbDebug;
            $this->flashMessage('No se pudo preparar la sesión de base de datos; no se modificaron datos.', 'danger');
            redirect(app_url('BaseDatos'));
            return;
        }
        $originalSqlMode = $modeResult ? (string) $modeResult->row()->sql_mode : '';
        $modes = array_filter(explode(',', $originalSqlMode), function ($mode) {
            return !in_array(strtoupper($mode), array('NO_ZERO_DATE', 'NO_ZERO_IN_DATE'), true);
        });
        if (!$this->db->query('SET SESSION sql_mode=' . $this->db->escape(implode(',', $modes)))) {
            $this->db->db_debug = $originalDbDebug;
            $this->flashMessage('No se pudo preparar la sesión de base de datos; no se modificaron datos.', 'danger');
            redirect(app_url('BaseDatos'));
            return;
        }
        // Required for the requested unassigned operator value 0000 when no such user exists.
        if (!$this->db->query('SET FOREIGN_KEY_CHECKS=0')) {
            $this->db->query('SET SESSION sql_mode=' . $this->db->escape($originalSqlMode));
            $this->db->db_debug = $originalDbDebug;
            $this->flashMessage('No se pudieron preparar las relaciones de la base; no se modificaron datos.', 'danger');
            redirect(app_url('BaseDatos'));
            return;
        }
        $started = $this->db->trans_begin();
        $ok = $started;
        if ($ok) {
            foreach ($this->relatedTables as $table) {
                if (!$this->db->empty_table($table)) {
                    $ok = false;
                    break;
                }
            }
            if ($ok && !$this->db->empty_table('tb_tickets')) {
                $ok = false;
            }
        }

        if ($ok) {
            $ok = $this->insertCsvRows($path, $headers['delimiter'], count($headers['headers']), $mapping);
        }
        if ($ok && $this->db->trans_status()) {
            $ok = $this->db->trans_commit();
        } else {
            $ok = false;
        }
        if (!$ok) {
            $this->db->trans_rollback();
        }
        $this->db->query('SET FOREIGN_KEY_CHECKS=1');
        $this->db->query('SET SESSION sql_mode=' . $this->db->escape($originalSqlMode));
        $this->db->db_debug = $originalDbDebug;

        if (!$ok) {
            $this->flashMessage('La importación falló. Se revirtió la operación y se conservaron los datos anteriores.', 'danger');
            redirect(app_url('BaseDatos'));
            return;
        }

        $inserted = $validation['rows'];
        $this->deleteCurrentStage();
        $this->session->unset_userdata('ticket_csv_backup_ready');
        $this->flashMessage('Base sustituida: se cargaron ' . number_format($inserted) . ' boletos. Usuarios sin cambios.', 'success');
        redirect(app_url('BaseDatos'));
    }

    public function clearTickets()
    {
        if (!$this->requireAdmin()) return;
        if (!$this->validPostToken()) {
            $this->flashMessage('Solicitud inválida. Recarga la página.', 'danger');
            redirect(app_url('BaseDatos'));
            return;
        }
        if (!$this->backupIsReady()) {
            $this->flashMessage('Descarga primero el respaldo completo de la base de datos.', 'warning');
            redirect(app_url('BaseDatos'));
            return;
        }

        $tables = array_merge(array('tb_tickets'), $this->relatedTables);
        $availableTables = $this->db->list_tables();
        foreach ($tables as $table) {
            if (!in_array($table, $availableTables, true)) {
                $this->flashMessage('No se encontró la tabla requerida ' . $table . '; no se modificaron datos.', 'danger');
                redirect(app_url('BaseDatos'));
                return;
            }
        }

        $originalDbDebug = $this->db->db_debug;
        $this->db->db_debug = false;
        if (!$this->db->query('SET FOREIGN_KEY_CHECKS=0')) {
            $this->db->db_debug = $originalDbDebug;
            $this->flashMessage('No se pudieron preparar las relaciones de la base; no se modificaron datos.', 'danger');
            redirect(app_url('BaseDatos'));
            return;
        }
        $started = $this->db->trans_begin();
        $ok = $started;
        if ($ok) {
            foreach ($this->relatedTables as $table) {
                if (!$this->db->empty_table($table)) {
                    $ok = false;
                    break;
                }
            }
            if ($ok && !$this->db->empty_table('tb_tickets')) $ok = false;
        }
        if ($ok && $this->db->trans_status()) {
            $ok = $this->db->trans_commit();
        } else {
            $ok = false;
        }
        if (!$ok) $this->db->trans_rollback();
        $this->db->query('SET FOREIGN_KEY_CHECKS=1');
        $this->db->db_debug = $originalDbDebug;

        if (!$ok) {
            $this->flashMessage('No se pudo limpiar la base. Se revirtieron los cambios.', 'danger');
        } else {
            $this->flashMessage('Base vacía. Se limpiaron boletos e historial relacionado; los usuarios siguen intactos.', 'success');
        }
        redirect(app_url('BaseDatos'));
    }

    private function requireAdmin()
    {
        if ($this->session->userdata('tipo') === 'Admin') return true;
        $this->output->set_status_header(403);
        $this->load->view('v_permission_denied');
        return false;
    }

    private function validPostToken()
    {
        $sessionToken = $this->session->userdata('database_csrf');
        $postToken = $this->input->post('csrf_token');
        return is_string($sessionToken) && is_string($postToken) && hash_equals($sessionToken, $postToken);
    }

    private function backupIsReady()
    {
        $createdAt = $this->session->userdata('ticket_csv_backup_ready');
        return is_numeric($createdAt) && (int) $createdAt >= time() - 7200;
    }

    private function stagePath($token)
    {
        if (!is_string($token) || !preg_match('/^[a-f0-9]{48}$/D', $token)) return false;
        return rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'escaneo_csv_' . $token . '.csv';
    }

    private function deleteCurrentStage()
    {
        $oldPath = $this->stagePath($this->session->userdata('ticket_csv_stage'));
        if ($oldPath && is_file($oldPath)) @unlink($oldPath);
        $this->session->unset_userdata(array('ticket_csv_stage', 'ticket_csv_name', 'ticket_csv_mapping'));
    }

    private function flashMessage($message, $type)
    {
        $this->session->set_flashdata('database_message', $message);
        $this->session->set_flashdata('database_message_type', $type);
    }

    private function detectDelimiter($line)
    {
        $bestDelimiter = ',';
        $bestCount = 1;
        foreach (array(',', ';', "\t") as $delimiter) {
            $count = count(str_getcsv($line, $delimiter, '"', '\\'));
            if ($count > $bestCount) {
                $bestCount = $count;
                $bestDelimiter = $delimiter;
            }
        }
        return $bestDelimiter;
    }

    private function getCsvHeaders($path)
    {
        $handle = fopen($path, 'rb');
        if (!$handle) return array('ok' => false, 'error' => 'No se pudo abrir el CSV.');
        $line = fgets($handle, 1048576);
        if ($line === false) {
            fclose($handle);
            return array('ok' => false, 'error' => 'El CSV no contiene encabezados.');
        }
        rewind($handle);
        $delimiter = $this->detectDelimiter($line);
        $headers = fgetcsv($handle, 1048576, $delimiter, '"', '\\');
        fclose($handle);
        if (!is_array($headers) || count($headers) < count($this->requiredFields)) {
            return array('ok' => false, 'error' => 'El CSV debe incluir encabezados y al menos cinco columnas.');
        }
        if (isset($headers[0])) $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $headers[0]);
        $normalized = array();
        foreach ($headers as $header) {
            $normalized[] = trim((string) $header);
        }
        if (count(array_unique($normalized)) !== count($normalized)) {
            return array('ok' => false, 'error' => 'Los encabezados del CSV deben ser únicos para poder mapearlos.');
        }
        return array('ok' => true, 'headers' => $normalized, 'delimiter' => $delimiter);
    }

    private function inspectCsv($path, $previewLimit)
    {
        $headerInfo = $this->getCsvHeaders($path);
        if (!$headerInfo['ok']) return $headerInfo;
        $handle = fopen($path, 'rb');
        fgetcsv($handle, 1048576, $headerInfo['delimiter'], '"', '\\');
        $preview = array();
        $rows = 0;
        while (($row = fgetcsv($handle, 1048576, $headerInfo['delimiter'], '"', '\\')) !== false) {
            if ($this->isBlankRow($row)) continue;
            $rows++;
            if (count($preview) < $previewLimit) $preview[] = $row;
            if ($rows > $this->maxCsvRows) {
                fclose($handle);
                return array('ok' => false, 'error' => 'El CSV supera el límite de 250,000 filas.');
            }
        }
        fclose($handle);
        if ($rows < 1) return array('ok' => false, 'error' => 'El CSV no contiene filas de datos.');
        return array('ok' => true, 'headers' => $headerInfo['headers'], 'preview' => $preview, 'rows' => $rows);
    }

    private function suggestMapping($headers)
    {
        $mapping = array();
        foreach ($this->requiredFields as $field) {
            $match = false;
            foreach ($headers as $index => $header) {
                if (strtolower(trim($header)) === $field) {
                    $match = $index;
                    break;
                }
            }
            $mapping[$field] = $match;
        }
        return $mapping;
    }

    private function validateCsvRows($path, $delimiter, $columnCount, $mapping)
    {
        $handle = fopen($path, 'rb');
        if (!$handle) return array('ok' => false, 'error' => 'No se pudo abrir el CSV.');
        fgetcsv($handle, 1048576, $delimiter, '"', '\\');
        $rowNumber = 1;
        $dataRows = 0;
        while (($row = fgetcsv($handle, 1048576, $delimiter, '"', '\\')) !== false) {
            $rowNumber++;
            if ($this->isBlankRow($row)) continue;
            if (count($row) !== $columnCount) {
                fclose($handle);
                return array('ok' => false, 'error' => 'La fila ' . $rowNumber . ' tiene ' . count($row) . ' columnas; se esperaban ' . $columnCount . '.');
            }
            foreach ($this->requiredFields as $field) {
                if (!isset($row[$mapping[$field]]) || trim((string) $row[$mapping[$field]]) === '') {
                    fclose($handle);
                    return array('ok' => false, 'error' => 'Falta el valor de ' . $field . ' en la fila ' . $rowNumber . '.');
                }
            }
            $control = trim((string) $row[$mapping['control']]);
            if (!preg_match('/^[0-9]+$/D', $control) || (float) $control > 2147483647) {
                fclose($handle);
                return array('ok' => false, 'error' => 'El control de la fila ' . $rowNumber . ' debe ser un entero positivo válido.');
            }
            foreach (array('folios' => 15, 'boleto' => 15, 'cantidad' => 15, 'cartera' => 15) as $field => $maxLength) {
                if (strlen(trim((string) $row[$mapping[$field]])) > $maxLength) {
                    fclose($handle);
                    return array('ok' => false, 'error' => 'El valor de ' . $field . ' excede 15 caracteres en la fila ' . $rowNumber . '.');
                }
            }
            $dataRows++;
            if ($dataRows > $this->maxCsvRows) {
                fclose($handle);
                return array('ok' => false, 'error' => 'El CSV supera el límite de 250,000 filas.');
            }
        }
        fclose($handle);
        if ($dataRows === 0) return array('ok' => false, 'error' => 'El CSV no contiene filas de datos.');
        return array('ok' => true, 'rows' => $dataRows);
    }

    private function insertCsvRows($path, $delimiter, $columnCount, $mapping)
    {
        $handle = fopen($path, 'rb');
        if (!$handle) return false;
        fgetcsv($handle, 1048576, $delimiter, '"', '\\');
        $batch = array();
        while (($row = fgetcsv($handle, 1048576, $delimiter, '"', '\\')) !== false) {
            if ($this->isBlankRow($row)) continue;
            if (count($row) !== $columnCount) {
                fclose($handle);
                return false;
            }
            $batch[] = array(
                'folios' => trim((string) $row[$mapping['folios']]),
                'boleto' => trim((string) $row[$mapping['boleto']]),
                'cantidad' => trim((string) $row[$mapping['cantidad']]),
                'cartera' => trim((string) $row[$mapping['cartera']]),
                'control' => (int) trim((string) $row[$mapping['control']]),
                'se_escaneo' => 'NO',
                'id_usuario' => '0000',
                'fecha_escaneado' => '0000-00-00',
                'hora_escaneado' => '00:00:00'
            );
            if (count($batch) >= 500) {
                if ($this->db->insert_batch('tb_tickets', $batch, null, 500) === false || !$this->db->trans_status()) {
                    fclose($handle);
                    return false;
                }
                $batch = array();
            }
        }
        fclose($handle);
        return empty($batch) || ($this->db->insert_batch('tb_tickets', $batch, null, 500) !== false && $this->db->trans_status());
    }

    private function isBlankRow($row)
    {
        foreach ($row as $value) {
            if (trim((string) $value) !== '') return false;
        }
        return true;
    }
}
