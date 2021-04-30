/* Things the user can select from are held in this object */
var query = {
	drugs : 
        [
        "oxycodone", "ethanol", "cocaine", "methamphetamine",
        "hydroxychloroquine", "fluoxetine"
        ],
	molecules : ["protein"],
	interactions : ["protein-protein"],
};


arrs = [query.drugs, query.molecules, query.interactions];

/* 
Generates a network graph with data returned from the server. Takes a query
response "queryRes" as an argument
*/
function graph_gen(queryRes)
{
    
    /* The network graph container is created */
    graphDiv = document.createElement("div");
    graphDiv.id = "cy";
    document.body.appendChild(graphDiv);

    var protProt = Object.values(queryRes.protein_protein);
    var prots = Object.values(queryRes.proteins);
    var drugGene = Object.values(queryRes.drug_gene);
    var drgs = Object.values(queryRes.drugs);

    /* 
    The cytoscape.js plugin is instantiated and initial paramaters
    are set
    */
    var cy = cytoscape({
        container: document.getElementById("cy"),
        style: [
            {
                selector: 'node',
                style: {
                    label: 'data(id)',
                    width: 10,
                    height: 10,
                    "font-size": 6
                }
            },

            {
                selector: 'edge',
                style: {
                    width: 0.5
                }
            }
        ]
    });
       
    /* Nodes and edges are added from the returned server data */
    for (var i = 0; i < prots.length; i++)
    {
        cy.add({data: {id: prots[i]}});
    }

    for (var i = 0; i < protProt.length; i += 2)
    {
        cy.add({
            data: {
                id: protProt[i] + "_" + protProt[i+1] + i,
                source: protProt[i],
                target: protProt[i+1]
            }
        });
    }

    cy.layout({name:'cose'}).run();
    cytoscape.warnings();
}

/* 
This function converts the user input checkboxes from the webpage into a JSON 
object and sends it to the server via AJAX. Then it calls the graph_gen
function
*/
function validate()
{

	/*
    Very sloppy, but this section basically serves to maintain the 
    structure of the 'query' object after the checkmark boxes are filtered. 
    */
	var selection = Object.fromEntries(Object.entries(query).map(([key, value]) => [key, value.filter(elem => document.getElementById(elem).checked)]));

	var selectionLen = Object.values(selection).filter(value => value.length > 0).length;
	var queryLen = Object.values(query).filter(value => value.length > 0).length;

    /* 
    A warning is generated if the user didn't fill a checkbox from every
    column
    */
	if (selectionLen !== queryLen)
	{
		var warned = document.getElementById("warning");

		if (typeof(warned) != 'undefined' && warned != null)
		{

			() => {}
		}

		else
		{
			var warning = document.createElement("span");
			warning.id = "warning";
			warning.style.color = "red";
			warning.innerHTML = "Please select at least one item from each column!"
			document.getElementById("userselect").appendChild(warning);
		}
	}

	else
	{
        /* 
        Removes the user selection section and displays a
        message while waiting on the server 
        */
        userSelect = document.getElementById("userselect");
        userSelect.parentNode.removeChild(userSelect);

        waitingMsg = document.createElement("p");
        waitingMsg.innerHTML = `Fetching data from server. Please
            be patient. This process can take several minutes...`;

        document.body.appendChild(waitingMsg);

        /* 
        Modifies the 'query' object to match the user selection. Then
        serializes the object to JSON, creates an HTTP AJAX request, and
        decodes the server response
        */
		query = selection;
		var obj, dbParam, xmlhttp, queryRes, x;
		obj = query;
		dbParam = JSON.stringify(obj);
		xmlhttp = new XMLHttpRequest();

		xmlhttp.onreadystatechange = function() 
        {
		  if (this.readyState == 4 && this.status == 200) 
          {

            /* Parses the response from the server */
			queryRes = JSON.parse(this.responseText);


            /* Removes waiting message and displays network graph */
            waitingMsg.parentNode.removeChild(waitingMsg);
            graph_gen(queryRes);
		  }
        };

		xmlhttp.open("POST", "query.php", true);
		xmlhttp.setRequestHeader("Content-type", "application/x-www-form-urlencoded");
		xmlhttp.send("x=" + dbParam);

	};

}


/* Generates a table with checkboxes for taking user input */
function table_gen()
{
	var tbl = document.getElementById("data_table");
	var maxlen = Math.max(query.drugs.length, query.molecules.length, query.interactions.length);

	/* 
    Generates the rows according to the longest list
	(molecules, drugs, interactions) with numbered IDs 
    */
	for (var i = 0; i < maxlen; i++) 
	{
		var row = document.createElement("tr");
		row.id = "row" + i;
		tbl.appendChild(row);

		/* Generates columns by similar logic with ID 'ri_colj' */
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


