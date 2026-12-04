<?php

namespace App\Abstract;

use App\Classes\CheckDocClass;
use App\Traits\Projectdetails\ProjectdetailsTrait;
use Knp\Snappy\Pdf;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Contracts\Translation\TranslatorInterface;

class PDFAbstract extends ControllerAbstract
{
    use ProjectdetailsTrait;

    // session variables
    protected static Pdf $pdf;
    protected static string $linkedPage; // page where the heading is linked to
    protected static bool $isPageLink; // type of page where the heading is linked to, e.g., application data
    protected static string $routeIDs = '';
    protected const string fragment = 'fragment'; // key for $boxContent and for placeholder in translations

    public function __construct(TranslatorInterface $translator, Pdf $pdf)
    {
        parent::__construct($translator);
        self::$pdf = $pdf;
    }

    // functions

    /** Translates \$string. If the pdf should not be saved on disk (i.e., if preview), \$string is then converted to a link.
     * @param string $string string to be translated and eventually converted
     * @param array $parameters if $string is a translation key, parameters for the translation
     * @param string $fragment fragment to be added to the link.
     * @return string converted string
     */
    protected function addHeadingLink(string $string, array $parameters = [], string $fragment = ''): string
    {
        $string = $this->translateStringPDF($string,$parameters);
        return (!self::$savePDF && self::$isPageLink && $fragment!==self::dummyString) ? $this->convertStringToLink($string,self::$linkedPage,self::$routeIDs,$fragment) : $string;
    }

    /** Creates the string indicating that the downloaded files are not the final ones.
     * @param string $type must equal 'application' oder 'participation'
     * @param array $allowedParam array with key 'isAllowed' and as bool as a string as value
     * @param bool $hasReviewDocs true if participant documents are created and reviewed, false otherwise. May only be provided if $type equals 'participation'
     * @return string string indicating that the downloaded files are not the final ones if the single documents should be created, an empty string otherwise
     */
    protected function getSingleDocsHint(Request $request,string $type, array $allowedParam, bool $hasReviewDocs = true): string
    {
        try {
            return self::$savePDF && !self::$isCompleteForm ? $this->translateStringPDF('singleDocuments.'.$type,array_merge($allowedParam,['isSingleDocs' => 'true', 'isComplete' => $this->getStringFromBool(CheckDocClass::getDocumentCheck($request,$this->translator,returnCheck: true)), 'hasReviewDocs' => $this->getStringFromBool($hasReviewDocs)])) : '';
        } catch (\Throwable) {
            return '';
        }
    }

    /** Replaces multiples whitespaces by a single space.
     * @param string $inputString string where multiple whitespaces get removed
     * @return string $inputString with one space between each word
     */
    protected function replaceMultipleWhitespace (string $inputString): string
    {
        $explodedClean = [];
        foreach (explode("\n",$inputString) as $string) {
            $explodedClean[] = preg_replace('/\h+/u',' ',trim($string)); // replace all horizontal whitespaces by single space
        }
        return implode("\n",$explodedClean);
    }

    /** Creates a string containing all languages the participant documents are translated into.
     * @param array<string, mixed> $informationArray array containing the information of the information page
     * @return string all languages the participant documents are translated into
     */
    protected function getTranslatedDocuments(array $informationArray): string
    {
        $tempArray = ($informationArray[self::documentTranslationNode][self::descriptionNode] ?? '') ?: [];
        $returnString = '';
        foreach ($tempArray as $selection => $description) {
            $returnString .= ', '.($description==='' ? $this->translateString('projectdetails.pages.information.documentTranslation.types.'.$selection) : $description);
        }
        return $returnString==='' ? '' : substr($returnString,2);
    }

    // methods

    /** Creates a pdf in the temporary folder with the session ID added to the filename.
     * @param Session $session current session
     * @param string $html html string to be converted to pdf
     * @param string $name name of the pdf file
     */
    protected function generatePDF(Session $session, string $html, string $name): void
    {
        self::$pdf->generateFromHtml($html,self::tempFolder.'/'.$name.$session->getId().'.pdf',overwrite: true); // add session ID to avoid overwriting if multiple users generate simultaneously
    }
}