<?php

// Replace the URL with the actual URL you want to fetch data from
$url = 'https://www.ups.com/us/en/support/shipping-support/shipping-costs-rates/fuel-surcharges.page';

// Fetch HTML content from the URL
$html = file_get_contents($url);

// Check if the HTML content is retrieved successfully
if ($html !== false) {
    // Load HTML string into SimpleXMLElement
    $xml = new SimpleXMLElement($html);

    // Use XPath to navigate to the desired element
    $result = $xml->xpath('/html/body/div[1]/div[3]/div/div/div/div[3]/div/div/div[3]/section[1]/div[2]/div[2]/table/tbody/tr[1]/td[5]');

    // Check if the XPath query returned any result
    if ($result) {
        // Extract the value
        $value = (string)$result[0];
        echo "The extracted value is: $value";
    } else {
        echo "XPath query did not match any element.";
    }
} else {
    echo "Failed to fetch HTML content from the URL.";
}

?>
