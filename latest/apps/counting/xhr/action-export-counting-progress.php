<?php
	session_start();
	@ini_set('memory_limit', '512M');
	@set_time_limit(180);
	include_once "../../../config/define.php";
	include_once "../../../include/db.php";
	require '../../../vendor/autoload.php';

	use PhpOffice\PhpSpreadsheet\Spreadsheet;
	use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
	use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
	use PhpOffice\PhpSpreadsheet\Cell\DataType;
	use PhpOffice\PhpSpreadsheet\Style\Alignment;
	use PhpOffice\PhpSpreadsheet\Style\Fill;

	@ini_set('display_errors', DEBUG_MODE ? 1 : 0);
	date_default_timezone_set(DEFAULT_TIMEZONE);

	$counting_id = isset($_POST['counting_id']) ? $_POST['counting_id'] : '';
	if (!is_scalar($counting_id) || !ctype_digit((string) $counting_id) || (int) $counting_id < 1) {
		echo json_encode(array(
			'success' => false,
			'msg' => 'Invalid counting_id.'
		));
		exit;
	}
	$counting_id = (int) $counting_id;

	$dbc = new dbc;
	$dbc->Connect();

	$file_name = "counting_export_".$counting_id.".xlsx";
	$file_path = "../../../binary/".$file_name;

	$spreadsheet = new Spreadsheet();
	$sheet = $spreadsheet->getActiveSheet();
	$sheet->setTitle('รายละเอียดการตรวจนับ');

	$columns = array(
		array('code', 'รหัสสินค้า'),
		array('name', 'รายการ'),
		array('serial', 'Serial Number'),
		array('status_label', 'สถานะ'),
		array('validated', 'วันที่ตรวจสอบ'),
		array('validator_name', 'ผู้ตรวจสอบข้อมูล'),
		array('action_label', 'ข้อแนะนำ'),
		array('counting_detail', 'รายละเอียด'),
		array('task_label', 'งาน'),

		array('counting_item_id', 'รหัสรายการตรวจนับ'),
		array('counting_id', 'รหัสการตรวจนับ'),
		array('asset_id', 'รหัสครุภัณฑ์'),
		array('brand', 'ยี่ห้อ'),
		array('category_id', 'รหัสหมวดหมู่'),
		array('category_name', 'หมวดหมู่'),
		array('asset_detail', 'รายละเอียดครุภัณฑ์'),
		array('unit_name', 'หน่วยนับ'),
		array('year_purchase', 'ปีที่ซื้อ/ได้มา'),
		array('date_depreciate', 'วันที่เริ่มคิดค่าเสื่อม'),
		array('date_warranty', 'วันที่สิ้นสุดประกัน'),
		array('asset_status_label', 'สถานะครุภัณฑ์'),
		array('old_location_id', 'รหัสตำแหน่งเดิม'),
		array('old_location_code', 'รหัสสถานที่เดิม'),
		array('old_location_name', 'ตำแหน่งเดิม'),
		array('new_location_id', 'รหัสตำแหน่งที่ตรวจพบ'),
		array('new_location_code', 'รหัสสถานที่ที่ตรวจพบ'),
		array('new_location_name', 'ตำแหน่งที่ตรวจพบ'),
		array('counting_status', 'สถานะการตรวจนับ (รหัส)'),
		array('action', 'ข้อแนะนำ (รหัส)'),
		array('validator_id', 'รหัสผู้ตรวจสอบ'),
		array('checked', 'วันที่ปิดงาน'),
		array('checker_id', 'รหัสผู้ปิดงาน'),
		array('checker_name', 'ผู้ปิดงาน'),
		array('counting_data', 'ข้อมูลเพิ่มเติม'),
		array('asset_created', 'วันที่สร้างข้อมูลครุภัณฑ์'),
		array('asset_updated', 'วันที่ปรับปรุงข้อมูลครุภัณฑ์'),
		array('asset_remark', 'หมายเหตุครุภัณฑ์'),
		array('asset_imgs', 'รูปภาพ'),
		array('task_ids', 'รหัสงาน'),
		array('task_types', 'ประเภทงาน'),
		array('task_statuses', 'สถานะงาน (รหัส)'),
		array('task_titles', 'ชื่องาน'),
		array('task_issued', 'วันที่สั่งงาน'),
		array('task_issuers', 'รหัสผู้สั่งงาน'),
		array('task_closed', 'วันที่ปิดงาน'),
		array('task_data', 'ข้อมูลงานเพิ่มเติม'),
		array('task_remarks', 'รายละเอียดงาน')
	);

	$status_labels = array(
		'0' => 'ไม่พบ',
		'1' => 'ปกติ',
		'2' => 'กำลังซ่อม'
	);
	$action_labels = array(
		'1' => 'ข้อมูลถูกต้อง',
		'2' => 'พบความเสียหาย',
		'3' => 'ผิดตำแหน่ง',
		'4' => 'ไม่พบของ',
		'5' => 'อื่น ๆ'
	);

	foreach ($columns as $index => $column) {
		$cell = $sheet->getCell(Coordinate::stringFromColumnIndex($index + 1).'1');
		$cell->setValueExplicit($column[1], DataType::TYPE_STRING);
	}

	$sql = "SELECT
			asm_counting_items.id AS counting_item_id,
			asm_counting_items.counting_id,
			asm_counting_items.asset_id,
			asm_counting_items.status AS counting_status,
			asm_counting_items.action,
			asm_counting_items.validated,
			asm_counting_items.validator AS validator_id,
			validator.name AS validator_name,
			asm_counting_items.checked,
			asm_counting_items.checker AS checker_id,
			checker.name AS checker_name,
			asm_counting_items.data AS counting_data,
			asm_counting_items.location_id AS new_location_id,
			new_location.code AS new_location_code,
			new_location.name AS new_location_name,
			asm_counting_items.detail AS counting_detail,

			asm_assets.code,
			asm_assets.name,
			asm_assets.brand,
			asm_assets.serial,
			asm_assets.detail AS asset_detail,
			asm_assets.cat_id AS category_id,
			asm_categories.name AS category_name,
			asm_assets.year_purchase,
			asm_assets.date_depreciate,
			asm_assets.date_warranty,
			asm_assets.status AS asset_status,
			asm_assets.location AS old_location_id,
			old_location.code AS old_location_code,
			old_location.name AS old_location_name,
			asm_assets.created AS asset_created,
			asm_assets.updated AS asset_updated,
			asm_assets.remark AS asset_remark,
			asm_assets.imgs AS asset_imgs,
			asm_assets.unit_name,

			task_summary.task_ids,
			task_summary.task_types,
			task_summary.task_statuses,
			task_summary.task_titles,
			task_summary.task_issued,
			task_summary.task_issuers,
			task_summary.task_closed,
			task_summary.task_data,
			task_summary.task_remarks
		FROM asm_counting_items
		LEFT JOIN asm_assets ON asm_counting_items.asset_id = asm_assets.id
		LEFT JOIN asm_categories ON asm_assets.cat_id = asm_categories.id
		LEFT JOIN asm_locations AS old_location ON asm_assets.location = old_location.id
		LEFT JOIN asm_locations AS new_location ON asm_counting_items.location_id = new_location.id
		LEFT JOIN os_users AS validator ON asm_counting_items.validator = validator.id
		LEFT JOIN os_users AS checker ON asm_counting_items.checker = checker.id
		LEFT JOIN (
			SELECT
				ams_tasks.counting_item_id,
				GROUP_CONCAT(ams_tasks.id ORDER BY ams_tasks.id SEPARATOR '\n') AS task_ids,
				GROUP_CONCAT(ams_tasks.type ORDER BY ams_tasks.id SEPARATOR '\n') AS task_types,
				GROUP_CONCAT(ams_tasks.status ORDER BY ams_tasks.id SEPARATOR '\n') AS task_statuses,
				GROUP_CONCAT(ams_tasks.title ORDER BY ams_tasks.id SEPARATOR '\n') AS task_titles,
				GROUP_CONCAT(ams_tasks.issued ORDER BY ams_tasks.id SEPARATOR '\n') AS task_issued,
				GROUP_CONCAT(ams_tasks.issuer ORDER BY ams_tasks.id SEPARATOR '\n') AS task_issuers,
				GROUP_CONCAT(ams_tasks.closed ORDER BY ams_tasks.id SEPARATOR '\n') AS task_closed,
				GROUP_CONCAT(ams_tasks.data ORDER BY ams_tasks.id SEPARATOR '\n') AS task_data,
				GROUP_CONCAT(ams_tasks.remark ORDER BY ams_tasks.id SEPARATOR '\n') AS task_remarks
			FROM ams_tasks
			INNER JOIN asm_counting_items AS task_items
				ON task_items.id = ams_tasks.counting_item_id
			WHERE task_items.counting_id = ".$counting_id."
			GROUP BY ams_tasks.counting_item_id
		) AS task_summary ON task_summary.counting_item_id = asm_counting_items.id
		WHERE asm_counting_items.counting_id = ".$counting_id."
		ORDER BY asm_assets.code, asm_counting_items.id";

	$result = $dbc->Query($sql);
	$row_number = 2;
	while ($line = $dbc->Fetch($result)) {
		$line['status_label'] = isset($status_labels[(string) $line['counting_status']])
			? $status_labels[(string) $line['counting_status']]
			: $line['counting_status'];
		$line['asset_status_label'] = isset($status_labels[(string) $line['asset_status']])
			? $status_labels[(string) $line['asset_status']]
			: $line['asset_status'];
		$line['action_label'] = isset($action_labels[(string) $line['action']])
			? $action_labels[(string) $line['action']]
			: $line['action'];
		$line['task_label'] = $line['task_ids'] === null ? '' : 'เพิ่มงานแล้ว';

		foreach ($columns as $index => $column) {
			$value = isset($line[$column[0]]) ? $line[$column[0]] : '';
			$sheet->getCell(Coordinate::stringFromColumnIndex($index + 1).$row_number)
				->setValueExplicit((string) $value, DataType::TYPE_STRING);
		}
		$row_number++;
	}

	$last_column = $sheet->getHighestColumn();
	$last_row = $sheet->getHighestRow();
	$sheet->freezePane('A2');
	$sheet->setAutoFilter('A1:'.$last_column.$last_row);
	$sheet->getStyle('A1:'.$last_column.'1')->applyFromArray(array(
		'font' => array('bold' => true, 'color' => array('rgb' => 'FFFFFF')),
		'fill' => array(
			'fillType' => Fill::FILL_SOLID,
			'startColor' => array('rgb' => '343A40')
		),
		'alignment' => array(
			'horizontal' => Alignment::HORIZONTAL_CENTER,
			'vertical' => Alignment::VERTICAL_CENTER,
			'wrapText' => true
		)
	));
	$sheet->getRowDimension(1)->setRowHeight(32);
	for ($column = 1; $column <= count($columns); $column++) {
		$column_name = Coordinate::stringFromColumnIndex($column);
		$header_width = mb_strwidth($columns[$column - 1][1], 'UTF-8');
		$sheet->getColumnDimension($column_name)->setWidth(min(max($header_width + 2, 10), 30));
	}
	$sheet->getStyle('A2:'.$last_column.$last_row)->getAlignment()->setVertical(Alignment::VERTICAL_TOP);

	$writer = new Xlsx($spreadsheet);
	$writer->save($file_path);

	echo json_encode(array(
		'success' => true,
		'file' => $file_path,
		'src' => "binary/".$file_name
	));

	$dbc->Close();
?>
