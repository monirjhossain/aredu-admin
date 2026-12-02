<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Scholarship management access (by users.role_id)
    |--------------------------------------------------------------------------
    | Roles: 1 Super Admin, 2 Admin, 3 Manager, 4 Branch Manager, 5 Account,
    | 6 IT Officer, 7 Editor, 8 Counselor, 9 Student.
    |
    | Same roles that already see the website content menu in the sidebar.
    | Covers the scholarship list, create, edit, delete, bulk publish/draft
    | and the scholarship options page.
    */
    'scholarship_role_ids' => [1, 2, 3, 7],

];
