<?php
header('Content-Type: text/plain; charset=UTF-8');

function getNumberInfo($number) {
    $api_url = "https://osint-info.great-site.net/num.php?key=Vishal&phone=" . urlencode($number);
    
    try {
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $api_url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/91.0.4472.124 Safari/537.36',
            CURLOPT_HTTPHEADER => [
                'Accept: application/json',
                'Content-Type: application/json'
            ]
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);
        
        if ($httpCode == 200 && !empty($response)) {
            $data = json_decode($response, true);
            
            if (json_last_error() === JSON_ERROR_NONE && isset($data['success'])) {
                return formatNumberInfo($data, $number);
            } else {
                return "❌ ERROR: Invalid response from number API\n\n📱 API Developed by @ERROR0101risback\n🌐 https://errorwebsite.wauza.com/";
            }
        } else {
            return "❌ ERROR: Failed to fetch number information (HTTP $httpCode)\n\n📱 API Developed by @ERROR0101risback\n🌐 https://errorwebsite.wauza.com/";
        }
        
    } catch (Exception $e) {
        return "❌ ERROR: " . $e->getMessage() . "\n\n📱 API Developed by @ERROR0101risback\n🌐 https://errorwebsite.wauza.com/";
    }
}

function formatNumberInfo($data, $number) {
    $output = "";
    
    // Header
    $output .= "📱 MOBILE NUMBER INFORMATION 📱\n";
    $output .= "══════════════════════════════════════\n\n";
    
    // Check if API call was successful and has results
    if (!$data['success'] || !isset($data['results']) || empty($data['results'])) {
        $output .= "❌ No information found for this number\n\n";
        $output .= "══════════════════════════════════════\n";
        $output .= "📱 API Developed by @ERROR0101risback\n";
        $output .= "🌐 https://errorwebsite.wauza.com/\n";
        return $output;
    }
    
    $records = $data['results'];
    $totalRecords = $data['records_found'];
    
    // Basic Search Info
    $output .= "🔍 SEARCH INFORMATION\n";
    $output .= "──────────────────────────────────────\n";
    $output .= "📞 Search Number : $number\n";
    $output .= "📊 Total Records : $totalRecords\n";
    $output .= "💾 Records Saved : " . $data['records_saved'] . "\n";
    $output .= "🔄 Already Exists : " . ($data['already_exists'] ? "Yes" : "No") . "\n\n";
    
    // Show ALL records without grouping
    foreach ($records as $index => $record) {
        $output .= "👤 RECORD " . ($index + 1) . " of $totalRecords\n";
        $output .= "──────────────────────────────────────\n";
        
        // Show ALL fields from the record
        $output .= "📱 Mobile Number     : " . (isset($record['mobile']) ? $record['mobile'] : 'N/A') . "\n";
        $output .= "👤 Full Name         : " . (isset($record['name']) ? $record['name'] : 'N/A') . "\n";
        $output .= "👨‍👦 Father's Name     : " . (isset($record['father_name']) ? $record['father_name'] : 'N/A') . "\n";
        $output .= "📞 Alternate Mobile  : " . (isset($record['alternate_mobile']) ? $record['alternate_mobile'] : 'N/A') . "\n";
        $output .= "🆔 ID Number         : " . (isset($record['id_number']) ? $record['id_number'] : 'N/A') . "\n";
        $output .= "📡 Telecom Circle    : " . (isset($record['telecom_circle']) ? $record['telecom_circle'] : 'N/A') . "\n";
        
        // Address Information - show complete raw address first
        if (isset($record['address']) && !empty($record['address'])) {
            $output .= "\n📍 RAW ADDRESS\n";
            $output .= "──────────────────────────────────────\n";
            $output .= $record['address'] . "\n";
            
            $output .= "\n📍 FORMATTED ADDRESS\n";
            $output .= "──────────────────────────────────────\n";
            $formattedAddress = formatAddress($record['address']);
            $output .= $formattedAddress . "\n";
        }
        
        // Show any additional fields that might be present
        $additionalFields = array_diff_key($record, array_flip(['mobile', 'name', 'father_name', 'alternate_mobile', 'id_number', 'telecom_circle', 'address']));
        
        if (!empty($additionalFields)) {
            $output .= "\n📋 ADDITIONAL INFORMATION\n";
            $output .= "──────────────────────────────────────\n";
            foreach ($additionalFields as $key => $value) {
                $formattedKey = str_replace('_', ' ', ucfirst($key));
                $output .= "🔹 $formattedKey : " . (is_array($value) ? json_encode($value) : $value) . "\n";
            }
        }
        
        // Add spacing between records
        if ($index < count($records) - 1) {
            $output .= "\n" . str_repeat("─", 50) . "\n\n";
        }
    }
    
    // Footer
    $output .= "\n══════════════════════════════════════\n";
    $output .= "📱 API Developed by @ERROR0101risback\n";
    $output .= "🌐 https://errorwebsite.wauza.com/\n";
    $output .= "💻 Number Info API v2.0\n";
    
    return $output;
}

function formatAddress($address) {
    // Clean and format the address
    $address = str_replace('!!', ' | ', $address);
    $address = str_replace('!', "\n                 ", $address);
    $address = str_replace('  ', ' ', $address);
    
    // Remove duplicate lines and clean up
    $lines = explode("\n", $address);
    $uniqueLines = array_unique($lines);
    $cleanLines = array_filter($uniqueLines, function($line) {
        return trim($line) !== '' && trim($line) !== '|';
    });
    
    return implode("\n", $cleanLines);
}

function validateNumber($number) {
    // Remove any non-digit characters
    $clean_number = preg_replace('/[^0-9]/', '', $number);
    
    // Check if it's a valid Indian mobile number (10 digits starting with 6-9)
    if (strlen($clean_number) == 10 && preg_match('/^[6-9]\d{9}$/', $clean_number)) {
        return $clean_number;
    }
    
    return false;
}

// Get number from URL parameter
$number = isset($_GET['number']) ? trim($_GET['number']) : '';
$number = isset($_GET['mobile']) ? trim($_GET['mobile']) : $number;

if (empty($number)) {
    echo "❌ ERROR: Please provide a mobile number parameter\n\n";
    echo "💡 USAGE:\n";
    echo "   https://errorwebsite.wauza.com/numberinfo.php?number=7906096646\n\n";
    echo "📝 EXAMPLES:\n";
    echo "   • 7906096646\n";
    echo "   • 9876543210\n";
    echo "   • 8765432109\n\n";
    echo "📱 API Developed by @ERROR0101risback\n";
    echo "🌐 https://errorwebsite.wauza.com/";
} else {
    $validated_number = validateNumber($number);
    
    if (!$validated_number) {
        echo "❌ ERROR: Invalid mobile number format\n\n";
        echo "📋 PROVIDED: $number\n";
        echo "✅ REQUIRED: 10-digit Indian mobile number (starts with 6-9)\n\n";
        echo "💡 VALID EXAMPLES:\n";
        echo "   • 7906096646\n";
        echo "   • 9876543210\n";
        echo "   • 8765432109\n\n";
        echo "📱 API Developed by @ERROR0101risback\n";
        echo "🌐 https://errorwebsite.wauza.com/";
    } else {
        $result = getNumberInfo($validated_number);
        echo $result;
    }
}
?>