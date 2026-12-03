<?php
/**
 * @license http://www.gnu.org/licenses/gpl-3.0.txt
 * @package ZoteroImport
 */

/**
 * Ingests files from the Zotero API.
 *
 * Zotero rejects file requests that pass the key in the URL, and Omeka's URL
 * ingester can't send headers. So this asks Zotero, with the key in a header,
 * where the file is stored, then downloads it from there. It asks just before
 * the download because the storage URL expires quickly.
 *
 * @package ZoteroImport
 */
class ZoteroImport_FileIngest extends Omeka_File_Ingest_Url
{
    protected $_privateKey;

    /**
     * @param string $privateKey The Zotero private key needed for the requests.
     */
    public function __construct($privateKey)
    {
        $this->_privateKey = $privateKey;
    }

    /**
     * Fetch a file from the Zotero API.
     *
     * @throws Omeka_File_Ingest_Exception
     * @param string $source The Zotero API file URL.
     * @param string $destination Destination file path.
     * @param array $fileInfo
     */
    protected function _transfer($source, $destination, array $fileInfo)
    {
        // Don't follow the redirect, so the key goes to Zotero only.
        $client = new Zend_Http_Client($source, array(
            'useragent' => 'Omeka/' . OMEKA_VERSION,
            'maxredirects' => 0,
        ));
        $client->setHeaders('Zotero-API-Key', $this->_privateKey);
        try {
            $response = $client->request('GET');
        } catch (Zend_Http_Client_Exception $e) {
            throw new Omeka_File_Ingest_Exception(
                'Could not transfer the file from "' . $source
                . '" to "' . $destination . '": ' . $e->getMessage());
        }

        $location = $response->getHeader('Location');
        if (!$response->isRedirect() || !$location) {
            $code = $response->getStatus();
            throw new Omeka_File_Ingest_Exception(
                "'$source' cannot be read: The server returned code '$code'");
        }

        parent::_transfer(trim($location), $destination, $fileInfo);
    }
}
