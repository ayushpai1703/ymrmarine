<?php
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) { http_response_code(404); exit; }
return [
    ['name'=>'Jangjit Singh Yadav', 'role'=>'Founder and Chairman', 'bio'=>'Guides company strategy and long-term relationships with clients and maritime partners.', 'photo'=>'assets/images/about/jangjit.jpg', 'avatar_initials'=>'JSY', 'sort_order'=>1, 'is_active'=>0],
    ['name'=>'Capt. Gaurav Yadav', 'role'=>'Director', 'bio'=>'Leads survey operations, drawing on seagoing experience in bunker measurement, stowage planning and vessel performance.', 'photo'=>'assets/images/about/gaurav.jpeg', 'avatar_initials'=>'GY', 'sort_order'=>2, 'is_active'=>0],
    ['name'=>'Sheetal Mehra', 'role'=>'Chief Financial Officer', 'bio'=>'Oversees financial planning, reporting and the financial management of survey operations.', 'photo'=>'assets/images/about/sheetal.png', 'avatar_initials'=>'SM', 'sort_order'=>3, 'is_active'=>0],
    ['name'=>'Jocelyne Hasemaki', 'role'=>'Head of Europe operations', 'bio'=>'Coordinates European assignments with local surveyors, port agents and vessel representatives.', 'photo'=>'assets/images/about/jocelyne.jpg', 'avatar_initials'=>'JH', 'sort_order'=>4, 'is_active'=>0],
    ['name'=>'Prakash Bommali', 'role'=>'Head of Global Operations', 'bio'=>'Connects regional teams and clients, overseeing survey schedules and the delivery of reports.', 'photo'=>'assets/images/about/prakash.jpg', 'avatar_initials'=>'PB', 'sort_order'=>5, 'is_active'=>0],
    ['name'=>'Ashok Janapala', 'role'=>'Head of Indian Operations', 'bio'=>'Manages survey attendance at Indian ports, including local coordination and client communication.', 'photo'=>'assets/images/about/ashok.png', 'avatar_initials'=>'AJ', 'sort_order'=>6, 'is_active'=>0],
    ['name'=>'Denny David', 'role'=>'Head of Middle East Operations', 'bio'=>'Oversees Middle East assignments and coordinates with port authorities and vessel operators.', 'photo'=>'assets/images/about/denny.png', 'avatar_initials'=>'DD', 'sort_order'=>7, 'is_active'=>0],
    ['name'=>'Apurva Dandekar', 'role'=>'Global Survey Coordinator', 'bio'=>'Brings together vessel schedules, surveyor availability and client instructions for assignments across regions.', 'photo'=>'', 'avatar_initials'=>'AD', 'sort_order'=>8, 'is_active'=>0],
];
