-- Change the netid value to reflect yours
USE jordanhernandez;

-- Drop the dna_records table if it already exists
DROP TABLE IF EXISTS drugs;
DROP TABLE IF EXISTS genes;
DROP TABLE IF EXISTS dginteract;
DROP TABLE IF EXISTS proteins;
DROP TABLE IF EXISTS protinteract;

-- DDL to create table
CREATE TABLE drugs(
    drugName VARCHAR(30),
    drugID VARCHAR(30),
    PRIMARY KEY (drugID)
);

CREATE TABLE dginteract(
    entrezID VARCHAR(30),
    drugID VARCHAR(30),
    CONSTRAINT PK_dginteract PRIMARY KEY (entrezID, drugID)
);

CREATE TABLE genes(
    geneName VARCHAR(30),
    genefullName VARCHAR(100),
    entrezID VARCHAR(30),
    interactID VARCHAR(100),
    CONSTRAINT PK_genes PRIMARY KEY (entrezID, interactID)
);

CREATE TABLE proteins(
    protName VARCHAR(30),
    stringID VARCHAR(50),
    PRIMARY KEY (stringID)
);

CREATE TABLE protinteract(
    stringIDA VARCHAR(50),
    stringIDB VARCHAR(50),
    reactScore DECIMAL(6,3),
    CONSTRAINT PK_protinteract PRIMARY KEY (stringIDA, stringIDB)
);


