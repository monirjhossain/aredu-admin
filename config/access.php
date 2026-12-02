<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Admin access by users.role_id
    |--------------------------------------------------------------------------
    | Roles: 1 Super Admin, 2 Admin, 3 Manager, 4 Branch Manager, 5 Account,
    | 6 IT Officer, 7 Editor, 8 Counselor, 9 Student.
    |
    | These are the roles that already see the website content menu in the
    | sidebar. The lists below make the routes follow the same rule.
    */

    // Scholarships: list, create, edit, delete, bulk publish/draft, options page
    'scholarship_role_ids' => [1, 2, 3, 7],

    // Other website content (posts, pages, sliders, services, testimonials, events,
    // success stories, universities, videos) plus categories, tags, video gallery,
    // home content and about content: full management
    'content_manage_role_ids' => [1, 2, 3, 7],

    // Inquiries / applications (applicant personal data): list, create, edit, QR codes,
    // convert to student. Branch Manager and Counselor are further limited to their branch
    // inside InquiryController. Account (5) handles application fees and conversions.
    'inquiry_role_ids' => [1, 2, 3, 4, 5, 8],

    // Student records (passport, contact, file details): same roles that see the Students menu
    'student_role_ids' => [1, 2, 3, 4, 5, 6, 7, 8],

    // Campaigns: same roles that see the Campaigns menu
    'campaign_role_ids' => [1, 2, 3, 6],

    // Read-only access for staff roles, only for the post types listed below
    // (staff open universities from the dashboard and from student applications)
    'content_view_role_ids' => [1, 2, 3, 4, 5, 6, 7, 8],
    'content_view_types' => ['university'],

    // User management (create / edit / disable staff accounts): same roles that see the Users menu.
    // Inside the module a user can only manage accounts with a LOWER role than their own,
    // and non-global roles (see config/dashboard.php all_branches_role_ids) only inside their branch.
    'user_management_role_ids' => [1, 2, 4],

    // Roles list (setting/roles) and website settings: Super Admin only
    'role_settings_role_ids' => [1],
    'website_settings_role_ids' => [1],

];
