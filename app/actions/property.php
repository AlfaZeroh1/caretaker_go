<?php
return [
    'save-property' => [function () {
        $d = validate($_POST, ['name' => 'required|max:120']); $id = input_int('id');
        $row = ['name' => trim($d['name']), 'location' => nullable(input('location')), 'caretaker_name' => nullable(input('caretaker_name')), 'caretaker_phone' => nullable(input('caretaker_phone')), 'notes' => nullable(input('notes'))];
        if ($id) { update('ppt_properties', $row, 'id = :id AND account_id = :a', ['id' => $id, 'a' => acc_id()]); json_ok([], 'Building saved'); }
        $count = (int)val("SELECT COUNT(*) FROM ppt_properties WHERE account_id = ?", [acc_id()]);
        if ($count >= free_limit('properties')) require_feature('multi_property');
        $id = insert('ppt_properties', $row + ['account_id' => acc_id()]);
        if ((int)account()['onboarding_step'] < 1) q("UPDATE acc_accounts SET onboarding_step = 1 WHERE id = ?", [acc_id()]);
        audit('property_add', 'Added building ' . $row['name']);
        json_ok(['id' => $id, 'redirect' => input('next') ?: page('units', ['property' => $id])], 'Building added');
    }, 'manager'],
    'generate-units' => [function () {
        $pid = (int)input_int('property_id'); if (!val("SELECT 1 FROM ppt_properties WHERE id = ? AND account_id = ?", [$pid, acc_id()])) throw new ValidationError(['property_id' => 'Choose the building.']);
        $floors = max(1, min(40, (int)input_int('floors', 1))); $per = max(1, min(60, (int)input_int('per_floor', 1)));
        $rent = (float)input_num('rent', 0); $dep = (float)input_num('deposit', $rent);
        if ($rent <= 0) throw new ValidationError(['rent' => 'Enter the usual monthly rent.']);
        $n = units_generate($pid, $floors, $per, (string)input('style', 'floors'), $rent, $dep, array_key_exists((string)input('unit_type'), UNIT_TYPES) ? (string)input('unit_type') : 'one_bed');
        if ((int)account()['onboarding_step'] < 3) q("UPDATE acc_accounts SET onboarding_step = 3 WHERE id = ?", [acc_id()]);
        audit('units_generate', "Generated $n houses");
        json_ok(['redirect' => input('next') ?: page('units', ['property' => $pid])], plural($n, 'house') . ' added');
    }, 'manager'],
    'save-unit' => [function () {
        $d = validate($_POST, ['unit_no' => 'required|max:20', 'rent' => 'required|numeric']); $id = input_int('id'); $acc = acc_id();
        $pid = (int)input_int('property_id', (int)val("SELECT id FROM ppt_properties WHERE account_id = ? ORDER BY id LIMIT 1", [$acc]));
        if (!val("SELECT 1 FROM ppt_properties WHERE id = ? AND account_id = ?", [$pid, $acc])) throw new ValidationError(['property_id' => 'Add your building first.']);
        $no = strtoupper(trim($d['unit_no']));
        if (val("SELECT 1 FROM ppt_units WHERE property_id = ? AND unit_no = ? AND id <> ?", [$pid, $no, (int)$id])) throw new ValidationError(['unit_no' => "House $no already exists."]);
        $row = ['unit_no' => $no, 'floor_no' => (int)input_int('floor_no', 0), 'floor_label' => nullable(input('floor_label')), 'unit_type' => array_key_exists((string)input('unit_type'), UNIT_TYPES) ? input('unit_type') : 'one_bed',
            'rent' => (float)input_num('rent'), 'deposit' => (float)input_num('deposit', 0), 'water_meter_no' => nullable(input('water_meter_no')), 'notes' => nullable(input('notes'))];
        if (in_array(input('status'), ['vacant', 'maintenance'], true) && !val("SELECT 1 FROM ppt_tenancies WHERE unit_id = ? AND status = 'active'", [(int)$id])) $row['status'] = input('status');
        if ($id) update('ppt_units', $row, 'id = :id AND account_id = :a', ['id' => $id, 'a' => $acc]);
        else { $id = insert('ppt_units', $row + ['account_id' => $acc, 'property_id' => $pid]); if ((int)account()['onboarding_step'] < 3) q("UPDATE acc_accounts SET onboarding_step = 3 WHERE id = ?", [$acc]); }
        json_ok(['id' => $id], 'House saved');
    }, 'manager'],
    'delete-unit' => [function () {
        $id = (int)input_int('id');
        if (val("SELECT 1 FROM ppt_tenancies WHERE unit_id = ?", [$id]) || val("SELECT 1 FROM bil_invoices WHERE unit_id = ?", [$id])) throw new RuntimeException('This house has history (tenants or bills), so it can\'t be deleted. Mark it under maintenance instead.');
        q("DELETE FROM ppt_units WHERE id = ? AND account_id = ?", [$id, acc_id()]); json_ok(['redirect' => page('units')], 'House deleted');
    }, 'manager'],
];
