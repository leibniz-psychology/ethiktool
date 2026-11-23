import { Controller } from "@hotwired/stimulus";
import {setElementVisibility, getSelected, setHint} from "../multiFunction";

export default class extends Controller {

    static targets = ['moneyMiddle','moneyEndSpecific','moneyEndDefault','moneyValue','moneyAmountReal','hoursAmountFlat','hoursValueDiv','hoursValue','hoursEndDefault','hoursEndSpecific','moneyFurther','compensationHint','compensationDiv','textInput'];

    static values = {
        compensationTypes: Array, // without 'no compensation'
        terminateHint: Array // 0: no compensation, 1: other
    }

    connect() {
        this.setCompensation();
        if (document.getElementById('moneyawardingDiv')!==null) {
            for (let type of this.compensationTypesValue) {
                this.setAwarding(type);
            }
        }
    }

    /** Sets the compensation widgets. */
    setCompensation() {
        let anyCompensation = getSelected(this.compensationTypesValue)[0];
        if (this.hasCompensationHintTarget) {
            setElementVisibility(this.compensationHintTarget,anyCompensation);
        }
        setElementVisibility(this.compensationDivTarget,anyCompensation);
        let hasAwarding = document.getElementById('moneyawardingDiv')!==null;
        if (this.hasMoneyFurtherTarget || hasAwarding) {
            for (let type of this.compensationTypesValue) {
                let isChecked = document.getElementById(type).checked;
                if (this.hasMoneyFurtherTarget) { // if money further is defined, all other elements are also defined
                    let isMoney = type==='money';
                    if (!isMoney) {
                        setElementVisibility(type+'DescriptionDiv', isChecked);
                    }
                    if (isMoney || type==='hours') {
                        setElementVisibility(type+'Amount', isChecked);
                        if (isMoney) {
                            setElementVisibility(this.moneyFurtherTarget, isChecked);
                            setElementVisibility(this.moneyMiddleTarget, isChecked); // text between label and spinner
                            setElementVisibility(this.moneyValueTarget, isChecked);
                            let isSpecific = this.moneyAmountRealTarget.checked;
                            setElementVisibility(this.moneyEndSpecificTarget, isSpecific);  // text after spinner
                            setElementVisibility(this.moneyEndDefaultTarget, !isSpecific); // alternative text after spinner; also shown if no amount selection is made
                        } else {
                            setElementVisibility(this.hoursValueDivTarget, this.hoursAmountFlatTarget.checked, 2);
                            let isOneHour = this.hoursValueTarget.value==='1';
                            setElementVisibility(this.hoursEndDefaultTarget, !isOneHour);
                            setElementVisibility(this.hoursEndSpecificTarget, isOneHour);
                        }
                        let target = isMoney ? this.moneyValueTarget.firstElementChild.firstElementChild : this.hoursValueTarget;
                        if (target.value!=='' && parseFloat(target.value)<=0) { // technical min is 0
                            target.value = 0.01;
                        }
                    }
                }
                if (hasAwarding) {
                    setElementVisibility(type+'awardingDiv',isChecked); // question for (de)selected type
                }
            }
            this.setInputHint();
        }
    }

    /** Sets the terminate widget.
     * @param event widget that invoked the method
     */
    setTerminate(event) {
        let value = event.target.value;
        let params = event.params;
        let isNothing = value==='nothing';
        let descriptionDiv = document.getElementById('terminateDescriptionDiv');
        setElementVisibility(descriptionDiv,isNothing && params.isDuration || value==='terminateOther');
        setHint(descriptionDiv,params.hints[isNothing ? 0 : 1]);
    }

    /** Sets the awarding widgets.
     * @param type either an event or a compensation type
     */
    setAwarding(type) {
        if (type.currentTarget!==undefined) { // event
            type = type.currentTarget.id.replace('Awarding',''); // currentTarget must be the div surrounding the choice and further inputs (if any) with the id type~'Awarding'
        }
        for (let choice of ['later','deliver','external','other']) {
            let curChoice = type+choice;
            let div = document.getElementById(curChoice+'Div');
            if (div!==null) {
                setElementVisibility(div,document.getElementById(curChoice).checked); // div belonging to the choice
            }

        }
        this.setInputHint();
    }

    /** Sets the hint saying that input are removed. */
    setInputHint() {
        if (this.hasTextInputTarget) {
            let isHint = true;
            for (let type of this.compensationTypesValue) {
                let later = type+'later';
                if (document.getElementById(type).checked && document.getElementById(later).checked && document.getElementById(later+'Informationcode').checked) {
                    isHint = false;
                }
            }
            for (let target of this.textInputTargets) {
                setElementVisibility(target,isHint);
            }
        }
    }
}