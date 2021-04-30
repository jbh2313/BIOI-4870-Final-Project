USE jordanhernandez;

DROP TABLE IF EXISTS drugs;
DROP TABLE IF EXISTS genes;
DROP TABLE IF EXISTS dginteract;
DROP TABLE IF EXISTS proteins;
DROP TABLE IF EXISTS protinteract;

-- The 'drugs' table holds information for specified drugs. Each drug
-- has a name and an ID.
CREATE TABLE drugs(
    drugName VARCHAR(30),
    drugID VARCHAR(30),
    PRIMARY KEY (drugID)
);

-- The 'dginteract' table holds information for drug-gene interactions.
CREATE TABLE dginteract(
    entrezID VARCHAR(30),
    drugID VARCHAR(30),
    CONSTRAINT PK_dginteract PRIMARY KEY (entrezID, drugID)
);

-- The 'genes' table holds information for genes that have been linked to
-- the specified drugs. The interactID is a unique id between each gene
-- and one specific drug
CREATE TABLE genes(
    geneName VARCHAR(30),
    genefullName VARCHAR(100),
    entrezID VARCHAR(30),
    interactID VARCHAR(100),
    CONSTRAINT PK_genes PRIMARY KEY (entrezID, interactID)
);


-- The 'proteins' table holds information for genes that have been linked to
-- the specified drugs
CREATE TABLE proteins(
    protName VARCHAR(30),
    stringID VARCHAR(50),
    PRIMARY KEY (stringID)
);


-- The 'protinteract' table holds information for protein-protein interactions
-- between proteins from the 'proteins' table. Each protein-protein 
-- interaction occurs between a protein (stringIDA) and another protein
-- (stringIDB)
CREATE TABLE protinteract(
    stringIDA VARCHAR(50),
    stringIDB VARCHAR(50),
    reactScore DECIMAL(6,3),
    CONSTRAINT PK_protinteract PRIMARY KEY (stringIDA, stringIDB)
);


