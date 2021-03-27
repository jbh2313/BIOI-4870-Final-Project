<?php
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

class Query {
	public $drugs;
	public $molecules;
	public $interactions;

	function __construct($drugs, $molecules, $interactions)
	{
		$this->drugs = $drugs;
		$this->molecules = $molecules;
		$this->interactions = $interactions;
	}

	// Converts elements of an object property array to a string with a 
	// desired separator between elements of the array
	function addSeparator($objArr, $sepChar)
	{
		$temp = "";

		foreach ($objArr as $item)
		{
		$temp .= implode(array($item)) . $sepChar;
		}

		$temp = chop($temp, $sepChar);
		return $temp;
	}
	
}

header("Content-Type: application/json; charset=UTF-8");
$req = json_decode($_POST["x"], false);

$query = new Query($req->drugs, $req->molecules, $req->interactions);


// From URL to get webpage contents  
$url = "https://dgidb.org/api/v2/interactions.json?drugs=" . $query->addSeparator($query->drugs, ",");

  
// Initialize a CURL session.  
$ch = curl_init();  
  
// Return Page contents.  
curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);  
  
// Grab URL and pass it to the variable  
curl_setopt($ch, CURLOPT_URL, $url);  
  
$result = curl_exec($ch);  
  
$result = json_decode($result);
//print_r($result->matchedTerms[1]);
 

echo json_encode($result->matchedTerms);



//var_dump($query->drugs);
//print_r($query->addSeparator($query->drugs));
//print_r($req["drugs"][1]);
//$query->addSeparator($query->drugs);
//echo "<br>";




//foreach ($query as $field)
//{
//	print_r($field);
//}

// // // DGIdb // // //
//
//$response = file_get_contents("https://dgidb.org/api/v2/interactions.json?drugs=cocaine");
//$response = json_decode($response);


//var_dump($response); vs print_r($response);
// Object form of the JSON response
//var_dump($response->matchedTerms[0]['interactions']);

// Array form (use json_decode true parameter)
//var_dump($response["matchedTerms"]);

// General API template:
//print_r($response->matchedTerms[0]->interactions[x]);
//
// where x is an int in the array. So each x is a new gene with more stuff
// to parse.
//
//
//print_r($response->matchedTerms[0]->interactions);
// // // // // // // //

// // // STRINGdb // // //
//
// Before querying with proteins, use the STRING protein resolution 
// table
// $resolved = https://string-db.org/api/json/get_string_ids?identifiers=p53%0dcdk2&species=9606
//
// $response = file_get_contents("https://string-db.org/api/json/network?identifiers=TP53%0dEGFR%0dCDK2&required_score=400");
// $response = json_decode($response);
// print_r($response);
// // // // // // // // //

//echo "$drugs\n" . "$molecules\n" . "$interactions\n";
//echo "Post: " . var_dump($bob) . "<br>";
#echo count($bob) . "<br>";
#echo $bob['email'][2];
//echo var_dump($bob['drugs'][0])

//
//
//
//
// From URL to get webpage contents  
//$url = "https://dgidb.org/api/v2/interactions.json?drugs=" . implode("", $query->drugs);

  
// Initialize a CURL session.  
//$ch = curl_init();  
  
// Return Page contents.  
//curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);  
  
// Grab URL and pass it to the variable  
//curl_setopt($ch, CURLOPT_URL, $url);  
  
//$result = curl_exec($ch);  
  
//$result = json_decode($result);
//print_r($result->matchedTerms[1]);
  
?>
