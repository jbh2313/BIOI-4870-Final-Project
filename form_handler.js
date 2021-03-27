
var query = {
	drugs : ["oxycodone", "ethanol"],
	molecules : ["protein", "miRNA"],
	interactions : ["protein-protein"],
};


	arrs = [query.drugs, query.molecules, query.interactions];
	//console.log(Object.values(query));
	//var keys = Object.keys(query).forEach(key => console.log(query[key]));
	//Object.values(query).forEach(val => console.log(val));
//
//
	//var res = Object.values(query).filter(value => value.length > 0);
//	console.log(res);



	//console.log(Object.entries(query)[0][1]);
//
//
// Generates a table with checkboxes for taking user input.
function table_gen()
{
	var tbl = document.getElementById("data_table");
	var maxlen = Math.max(query.drugs.length, query.molecules.length, query.interactions.length);

	// Generates the rows according to the longest list
	// (molecules, drugs, interactions) with numbered IDs
	for (var i = 0; i < maxlen; i++) 
	{
		var row = document.createElement("tr");
		row.id = "row" + i;
		tbl.appendChild(row);

		// Generates columns by similar logic with ID 'ri_colj'
		for (var j =0; j < 3; j++)
		{

			var col = document.createElement("td");
			col.id = "r" + i + "_col" + j;
			row.appendChild(col);

			if (i < arrs[j].length)
			{
				value = arrs[i, j][i];
				col.innerHTML = "<input type=\"checkbox\" id=\"" + value + 
								"\"> <label for=\"" + value + "\">" + value + 
								"</label>";
				
			}
		}
	}
}

function validate()
{

	// Very dirty, but it basically serves to maintain the structure of the 
	// 'query' object after the checkmark boxes are filtered.
	var selection = Object.fromEntries(Object.entries(query).map(([key, value]) => [key, value.filter(elem => document.getElementById(elem).checked)]));

		
	selectionLen = Object.values(selection).filter(value => value.length > 0).length;
	queryLen = Object.values(query).filter(value => value.length > 0).length;

	if (selectionLen !== queryLen)
	{
		warned = document.getElementById("warning");

		if (typeof(warned) != 'undefined' && warned != null)
		{

			() => {}
		}

		else
		{
			warning = document.createElement("span");
			warning.id = "warning";
			warning.style.color = "red";
			warning.innerHTML = "Please select at least one item from each column!"
			document.getElementById("userinput").appendChild(warning);
		}
	}

	else
	{

		query = selection;
		var obj, dbParam, xmlhttp, myObj, x, txt = "";
		//obj = { "limit":10 };
		obj = query;
		dbParam = JSON.stringify(obj);
		console.log(dbParam);
		xmlhttp = new XMLHttpRequest();
		xmlhttp.onreadystatechange = function() {
		  if (this.readyState == 4 && this.status == 200) {

			console.log(this.responseText);
			myObj = JSON.parse(this.responseText);

			for (x in myObj) {
			  txt += myObj[x] + "<br>";
			}
			document.getElementById("demo").innerHTML = txt;
		  }
		};
		xmlhttp.open("POST", "query.php", true);
		xmlhttp.setRequestHeader("Content-type", "application/x-www-form-urlencoded");
		xmlhttp.send("x=" + dbParam);

	};

}
