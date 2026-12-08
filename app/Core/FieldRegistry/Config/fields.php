<?php

/**
 * Product Spec Field Registry
 * key           => spec_key lưu trong DB
 * label         => nhãn tiếng Việt hiển thị
 * type          => text | textarea | number
 * crawler_selector => CSS selector trên trang CellphoneS (null = không crawl)
 * sort_order    => thứ tự hiển thị
 */
return [
    'screen'        => ['label' => 'Màn hình',           'type' => 'text',     'crawler_selector' => '.technical-content tr:contains("Màn hình") td:last-child, .parameter-table tr:contains("Màn hình") td:last-child', 'sort_order' => 1],
    'cpu'           => ['label' => 'Chip xử lý (CPU)',   'type' => 'text',     'crawler_selector' => '.technical-content tr:contains("Chip") td:last-child, .parameter-table tr:contains("Chip") td:last-child',         'sort_order' => 2],
    'ram'           => ['label' => 'RAM',                 'type' => 'text',     'crawler_selector' => '.technical-content tr:contains("RAM") td:last-child, .parameter-table tr:contains("RAM") td:last-child',           'sort_order' => 3],
    'storage'       => ['label' => 'Bộ nhớ trong',       'type' => 'text',     'crawler_selector' => '.technical-content tr:contains("Bộ nhớ trong") td:last-child',                                                      'sort_order' => 4],
    'rear_camera'   => ['label' => 'Camera sau',         'type' => 'text',     'crawler_selector' => '.technical-content tr:contains("Camera sau") td:last-child',                                                        'sort_order' => 5],
    'front_camera'  => ['label' => 'Camera trước',       'type' => 'text',     'crawler_selector' => '.technical-content tr:contains("Camera trước") td:last-child',                                                      'sort_order' => 6],
    'battery'       => ['label' => 'Pin',                 'type' => 'text',     'crawler_selector' => '.technical-content tr:contains("Pin") td:last-child, .parameter-table tr:contains("Pin") td:last-child',           'sort_order' => 7],
    'os'            => ['label' => 'Hệ điều hành',       'type' => 'text',     'crawler_selector' => '.technical-content tr:contains("Hệ điều hành") td:last-child',                                                      'sort_order' => 8],
    'sim'           => ['label' => 'SIM',                 'type' => 'text',     'crawler_selector' => '.technical-content tr:contains("SIM") td:last-child',                                                               'sort_order' => 9],
    'connectivity'  => ['label' => 'Kết nối',            'type' => 'text',     'crawler_selector' => '.technical-content tr:contains("Kết nối") td:last-child',                                                           'sort_order' => 10],
    'dimensions'    => ['label' => 'Kích thước & Trọng lượng', 'type' => 'text', 'crawler_selector' => '.technical-content tr:contains("Kích thước") td:last-child',                                                    'sort_order' => 11],
    'color'         => ['label' => 'Màu sắc',            'type' => 'text',     'crawler_selector' => null,                                                                                                                 'sort_order' => 12],
    'warranty'      => ['label' => 'Bảo hành',           'type' => 'text',     'crawler_selector' => null,                                                                                                                 'sort_order' => 13],
    'made_in'       => ['label' => 'Xuất xứ',            'type' => 'text',     'crawler_selector' => '.technical-content tr:contains("Xuất xứ") td:last-child',                                                           'sort_order' => 14],
];
