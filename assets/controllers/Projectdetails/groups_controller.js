import { Controller } from "@hotwired/stimulus";
import {setElementVisibility, getSelected, checkTextareaInput} from "../multiFunction";

export default class extends Controller {

    static targets = ['minAge','maxAge','unlimited','healthy','wards','physical','dependent','examinedConsent','examinedDescription','wardsHint','informationII','attendance','informationMeasures','attendanceMeasures','informationIIMeasures','voluntaryHint','disease','criteriaHint','includeStart','include'];

    static values = {
        examined: Array,
        hasTextInput: Boolean, // true if any input may be removed if wards or examinedConsent is deselected
        criteriaHint: Array, // 0: participants, 1: children, 2: wards
        includeStart: Array, // 0: participants, 1: children, 2: wards
        firstInclude: Array, // 0: min age equals 1, 1: min age unequal to 1. In each array: 0: max age equals 1, 1: max age unequal 1. In each array: 0: participants, 1: children, 2: wards. In each array: 0: no upper limit, 1: same limit, 2: different limits
        firstIncludeSentence: String // first inclusion sentence as displayed in the text area
    }

    connect() {
        this.allowMinChange = this.minAgeTarget!==''; // true if a valid key (a number) is pressed inside the min age field or the field is not empty
        this.setExamined();
        if (this.hasVoluntaryHintTarget) {
            this.setVoluntaryHint();
            for (let target of this.dependentTargets) {
                target.addEventListener('change', () => {
                    this.setVoluntaryHint();
                });
            }
        }
        if (this.hasCriteriaHintTarget) {
            this.setCriteria();
        }
        this.physicalTarget.addEventListener('change', () => { // set visibility of disease question
           setElementVisibility(this.diseaseTarget,this.physicalTarget.checked);
        });
        // prevent automatic selection of wards if arrows are pressed/clicked if no min age was entered before
        this.minAgeTarget.addEventListener('keydown', (event) => { // allow number inputs by key press
            if (!this.allowMinChange) {
                let value = event.key;
                this.allowMinChange = value>='0' && value<='9';
            }
        })
        this.minAgeTarget.addEventListener('change', () => { // set min age if empty and arrow was clicked
            if (!this.allowMinChange && ['0','1'].includes(this.minAgeTarget.value) && !this.wardsTarget.checked) { // depending on if the up or down arrow was pressed/clicked, min age is either 1 or 0
                this.minAgeTarget.value = 18;
                this.setExamined();
            }
            this.allowMinChange = this.minAgeTarget.value!=='';
        });
    }

    // methods that are called from the template

    /** Sets the 'params' value of the event and calls 'checkTextareaInput'.
     * @param event widget that invoked the method
     */
    checkFirstInclusion(event) {
        let eventStart = event.target.selectionStart;
        let startLength = this.firstIncludeSentenceValue.length;
        let keyPressed = event.code;
        if (eventStart<=startLength // cursor is in the first line
                && !['ArrowLeft','ArrowUp','ArrowRight','ArrowDown','Tab','Home','End','PageUp','PageDown'].includes(keyPressed) // navigating with arrow keys and tabbing to another field is always allowed
                && !(eventStart===startLength && keyPressed==='Enter') // pressing enter at the end of the first line is allowed
            || eventStart===(startLength+1) && (event.target.value.split("\n")[1] ?? '')!=='' && keyPressed==='Backspace') { // pressing backspace at the start of the second line is only allowed if the second line is empty
            event.preventDefault();
        }
    }

    // methods that are called from the template and from within this class

    /** Sets the age and examined widgets including the text field. */
    setExamined() {
        let minAge = this.minAgeTarget.value;
        minAge = minAge>100 ? 100 : minAge; // if a value greater than 100 is entered, it is updated after this check
        let isMinAge = minAge!=='';
        let maxAge = this.maxAgeTarget.value;
        let isMaxAge = maxAge!=='';
        let isMax18 = isMaxAge && maxAge>17;
        let isUnlimited = this.unlimitedTarget.checked;
        let isHealthy = this.healthyTarget.checked;
        let isWards = this.wardsTarget.checked;
        let isUnder14 = isMinAge && minAge<14;
        // set age
        if (isHealthy && isWards) { // healthy and wards can both be checked only if both ages are below 18
            if (isMinAge && minAge>17) {
                minAge = 17;
            }
            if (isMax18) {
                maxAge = 17;
            }
        }
        if (isUnder14) {
            this.unlimitedTarget.checked = false;
            isUnlimited = false;
            maxAge = isMax18 ? 17 : maxAge;
        }
        if (isUnlimited) {
            maxAge = '';
            isMaxAge = false;
        }
        if (isMinAge && isMaxAge && parseInt(minAge)>parseInt(maxAge)) {
            maxAge = minAge;
        }
        this.minAgeTarget.value = isMinAge ? Math.floor(minAge) : ''; // prevent decimals
        this.maxAgeTarget.value = isMaxAge ? Math.floor(maxAge) : ''; // prevent decimals
        isWards = isWards || isUnder14;
        this.wardsTarget.checked = isWards;
        // enable/disable widgets
        this.maxAgeTarget.disabled = isUnlimited;
        this.unlimitedTarget.disabled = isUnder14 || isHealthy && isWards;
        let healthyWards = !isUnder14 && (isMaxAge && maxAge>17 || isUnlimited);
        this.healthyTarget.disabled = isWards && healthyWards;
        if (isUnder14) {
            this.wardsTarget.addEventListener('click',this.preventEvent);
        } else {
            this.wardsTarget.removeEventListener('click',this.preventEvent);
        }
        this.wardsTarget.disabled = isHealthy && healthyWards;
        // description text field
        let [, numSelected] = getSelected(this.examinedValue);
        setElementVisibility(this.examinedDescriptionTarget,isMinAge && minAge<18 || numSelected>1 || numSelected===1 && !isHealthy);
        setElementVisibility(this.wardsHintTarget,isWards); // hint between age and examined
        // remove hint
        if (this.hasTextInputValue) {
            let isExaminedConsent = this.examinedConsentTarget.checked;
            let isNeitherWardsNorExamined = !isWards && !isExaminedConsent;
            if (this.hasInformationIITarget) { // only wards input may be removed
                setElementVisibility(this.informationIITarget,!isWards && !this.hasAttendanceTarget && (!this.hasInformationMeasuresTarget && !this.hasAttendanceMeasuresTarget || isExaminedConsent));
            }
            if (this.hasAttendanceTarget) { // only attendance in information and eventually any further wards input may be removed
                setElementVisibility(this.attendanceTarget,!isWards && !this.hasInformationIITarget && (!this.hasInformationMeasuresTarget || isExaminedConsent));
            }
            if (this.hasInformationMeasuresTarget) { // only information measures in information may be removed
                setElementVisibility(this.informationMeasuresTarget,!isExaminedConsent && (!this.hasAttendanceTarget || isWards));
            }
            if (this.hasAttendanceMeasuresTarget) { // attendance and information measures in information and eventually any further wards input may be removed
                setElementVisibility(this.attendanceMeasuresTarget,isNeitherWardsNorExamined);
            }
            if (this.hasInformationIIMeasuresTarget) { // information measures in information and any wards input may be removed
                setElementVisibility(this.informationIIMeasuresTarget,isNeitherWardsNorExamined && !this.hasAttendanceMeasuresTarget);
            }
        }
        // criteria
        if (this.hasCriteriaHintTarget) {
            let addressee = 0; // participants
            if (isWards) {
                if (isUnder14 || isMaxAge && maxAge<18 && !isUnlimited) {
                    addressee = 1; // children
                } else {
                    addressee = 2; // wards
                }
            }
            this.criteriaHintTarget.innerHTML = this.criteriaHintValue[addressee]; // hint below heading
            this.includeStartTarget.textContent = this.includeStartValue[addressee]; // start of inclusion
            // first inclusion criterion
            let include = this.includeTarget.value.split("\n");
            let minAgeSingular = minAge==='1';
            let maxAgeSingular = maxAge==='1';
            this.firstIncludeSentenceValue = this.firstIncludeValue[minAgeSingular ? 0 : 1][maxAgeSingular ? 0 : 1][addressee][isUnlimited ? 0 : (minAge===maxAge || !isMinAge || !isMaxAge ? 1 : 2)].replace(maxAgeSingular ? '1' : '101',isMaxAge ? maxAge : 'X').replace(minAgeSingular ? '1' : '0' ,isMinAge ? minAge : (isMaxAge && !isUnlimited ? maxAge : 'X'));
            include[0] = this.firstIncludeSentenceValue;
            this.includeTarget.value = include.join("\n");
        }
    }

    /** Enables/Disables the criteria widgets. */
    setCriteria() {
        for (let criterion of ['include','exclude']) {
            let text = document.getElementById(criterion+'Text');
            let input = text.value.trim();
            let checkbox = document.getElementById(criterion);
            text.disabled = checkbox.checked;
            checkbox.disabled = criterion==='include' ? input.split("\n").length>1 : input!=='';
        }
    }

    // methods that are called from within this class

    /** Sets the hint that voluntary inputs on the consent page are about to be deleted. */
    setVoluntaryHint() {
        let isVisible = true;
        for (let target of this.dependentTargets) {
            isVisible = isVisible && !target.checked;
        }
        setElementVisibility(this.voluntaryHintTarget,isVisible);
    }

    /** Prevents the event from being executed.
     * @param event widget that invoked the method
     */
    preventEvent(event) {
        event.preventDefault();
    }
}