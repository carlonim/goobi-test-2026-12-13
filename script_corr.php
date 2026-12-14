<?php
include '/vendor/autoload.php';

$repo = acdhOeaw\arche\lib\Repo::factoryFromUrl('https://arche-curation.acdh-dev.oeaw.ac.at/api/');
$schema = $repo->getSchema();
$searchConfig = new acdhOeaw\arche\lib\SearchConfig();
// request all children
$searchConfig->metadataMode = '999_999_0_0';
$searchConfig->metadataParentProperty = $repo->getSchema()->parent;
// just to minimize the amount of data fetched from the repo to make it faster
// would work without two next lines as well
$searchConfig->resourceProperties = [(string) $schema->parent, (string) $schema->id];
$searchConfig->relativesProperties = [(string) $schema->parent];
$res = $repo->getResourceById('https://id.acdh.oeaw.ac.at/woldan', $searchConfig);


// generate the new metadata property values
$oeaw = quickRdf\DataFactory::namedNode('https://id.acdh.oeaw.ac.at/oeaw');
$basis = quickRdf\DataFactory::namedNode('https://id.acdh.oeaw.ac.at/basisoeaw');
$rhProp = quickRdf\DataFactory::namedNode('https://vocabs.acdh.oeaw.ac.at/schema#hasRightsHolder');
$mcProp = quickRdf\DataFactory::namedNode('https://vocabs.acdh.oeaw.ac.at/schema#hasMetadataCreator');
$newMeta = new quickRdf\Dataset();
$newMeta->add(quickRdf\DataFactory::quad(quickRdf\DataFactory::namedNode('https://id.acdh.oeaw.ac.at/woldan'), $rhProp, $oeaw));
$newMeta->add(quickRdf\DataFactory::quad(quickRdf\DataFactory::namedNode('https://id.acdh.oeaw.ac.at/woldan'), $mcProp, $basis));
foreach ($res->getGraph()->getDataset()->listSubjects(new termTemplates\PredicateTemplate($schema->parent)) as $sbj) {
    $newMeta->add(quickRdf\DataFactory::quad($sbj, $rhProp, $oeaw));
    $newMeta->add(quickRdf\DataFactory::quad($sbj, $mcProp, $basis));
}
// save to file
quickRdfIo\Util::serialize($newMeta, 'text/turtle', 'pathTofile.ttl');