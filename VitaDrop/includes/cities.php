<?php
// Indian Cities List for Dropdowns
function getCities() {
    return [
        'Agra', 'Ahmedabad', 'Ajmer', 'Allahabad', 'Amritsar',
        'Aurangabad', 'Bengaluru', 'Bhopal', 'Bhubaneswar',
        'Chandigarh', 'Chennai', 'Coimbatore', 'Dehradun',
        'Delhi', 'Faridabad', 'Ghaziabad', 'Goa', 'Gurgaon',
        'Guwahati', 'Hyderabad', 'Indore', 'Jaipur', 'Jamshedpur',
        'Jodhpur', 'Kanpur', 'Kochi', 'Kolkata', 'Kozhikode',
        'Lucknow', 'Ludhiana', 'Madurai', 'Mangalore', 'Meerut',
        'Mumbai', 'Mysuru', 'Nagpur', 'Nashik', 'Navi Mumbai',
        'Noida', 'Patna', 'Pune', 'Raipur', 'Rajkot', 'Ranchi',
        'Surat', 'Thane', 'Thiruvananthapuram', 'Vadodara',
        'Varanasi', 'Vijayawada', 'Visakhapatnam', 'Warangal'
    ];
}

// Blood Groups
function getBloodGroups() {
    return ['A+', 'A-', 'B+', 'B-', 'O+', 'O-', 'AB+', 'AB-'];
}

// Render city dropdown options
function cityOptions($selected = '') {
    $html = '<option value="">-- Select City --</option>';
    foreach (getCities() as $city) {
        $sel = ($selected === $city) ? 'selected' : '';
        $html .= "<option value=\"$city\" $sel>$city</option>";
    }
    return $html;
}

// Render blood group dropdown options
function bloodGroupOptions($selected = '') {
    $html = '<option value="">-- Select Blood Group --</option>';
    foreach (getBloodGroups() as $bg) {
        $sel = ($selected === $bg) ? 'selected' : '';
        $html .= "<option value=\"$bg\" $sel>$bg</option>";
    }
    return $html;
}
?>
