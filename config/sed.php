<?php

return [

    /*
    | Project codes (code => title) handled by the Socioeconomic Division.
    */
    'projects' => [
        'TSE-000-000' => 'Socioeconomics Division',
        'TSE-100-000' => 'Statistical Series on the Rice Economy',
        'TSE-200-000' => 'Socioeconomic Researches on the Philippine Rice Industry',
        'TSE-300-000' => 'Policy Research and Advocacy',
    ],

    /*
    | Document categories available under every project (slug => label).
    */
    'categories' => [
        'protocol' => 'Protocol',
        'ppmp' => 'PPMP',
        'proposal' => 'Proposal',
        'reports' => 'Reports',
        'legal' => 'Legal',
    ],

    // Type of Document chosen when a file is added to the Legal tab (code => label).
    'legal_types' => [
        'MOA' => 'MOA (Memorandum of Agreement)',
        'LOA' => 'LOA (Letter of Agreement)',
        'MOU' => 'MOU (Memorandum of Understanding)',
    ],

    // Tabs where each file is added one at a time with its own title (PPMP also asks for a year).
    'titled_categories' => ['ppmp', 'proposal', 'reports'],

    /*
    | Service Contractor documents (slug => label).
    */
    'contract_types' => [
        'contract' => 'Contract',
        'rfp' => 'RFP',
    ],

    // Heading of the upload form for each contract type.
    'contract_upload_titles' => [
        'contract' => 'Add SC Contract (Scanned)',
        'rfp' => 'Add Request for Personnel (RFP)',
    ],

    // Rows per page in the Inventory and Contracts lists.
    'per_page_options' => [10, 20, 50, 100],
    'per_page_default' => 10,

    'allowed_extensions' => ['pdf', 'doc', 'docx', 'xls', 'xlsx'],

    // Per file, in kilobytes. Remember to raise upload_max_filesize / post_max_size in php.ini too.
    'max_upload_kilobytes' => 20480,

    'inventory' => [
        'categories' => [
            'Office Supplies',
            'Office Equipment',
            'IT Equipment',
            'Furniture',
            'Vehicle',
            'Field Equipment',
            'Other',
        ],
        // Starting list only: it is copied into the database once. Add or remove people from the Inventory page afterwards.
        'accountables' => [
            'Aileen C. Litonjua',
            'Alice B. Mataia',
            'Jaime A. Manalo IV',
            'Marco Antonio M. Baltazar',
            'Rowena G. Manalili',
            'Suennie Jane P. De Leon',
        ],
        'conditions' => ['Serviceable', 'Unserviceable', 'Under Repair', 'For Repair'],
        // Suggested parts for an IT Equipment "Set" (for example a Desktop Set).
        'set_components' => ['Power Supply', 'Monitor', 'Keyboard', 'Mouse', 'System Unit (CPU)', 'Webcam'],
    ],
];
