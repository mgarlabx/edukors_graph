"""Apply narrow Moodle hooks to an upstream player; fail on unexpected upstream changes."""
from pathlib import Path
import sys
source = Path(sys.argv[1])
target = Path(sys.argv[2])
s = source.read_text()
def replace(old, new):
    global s
    assert s.count(old) == 1, f'Expected one player hook: {old[:100]}'
    s = s.replace(old, new, 1)
replace('read(){try{const e=window.localStorage.getItem(this.#g);', 'read(){if(window.edukorsRead)return window.edukorsRead();try{const e=window.localStorage.getItem(this.#g);')
replace('write(e){this.#b=e;try{window.localStorage.setItem', 'write(e){this.#b=e;if(window.edukorsWrite)window.edukorsWrite(e);try{window.localStorage.setItem')
# Save input drafts as soon as quiz/form/bool changes, preserving the player's state format.
replace('this.#W.sync(this.#B)}#ye(e)', 'this.#W.sync(this.#B);if(!this.#X&&["quiz","form","bool"].includes(this.#K.step(this.#U.currentId)?.type)){const a=this.#W.collect().answer;this.#U={...this.#U,answers:{...this.#U.answers,[this.#U.currentId]:a}};this.#Se();window.edukorsDraft?.(this.#U)}}#ye(e)')
a=s.index('#Le(e){if(!this.#W?.isReady)return;')
b=s.index('#qe(e){',a)
old=s[a:b]
new=old.replace('#Le(e){if(!this.#W?.isReady)return;', 'async #Le(e){if(!this.#W?.isReady||this.edukorsBusy)return;this.edukorsBusy=true;try{')
new=new.replace('this.#U={...this.#U,currentId:o,history:[...i,r],vars:n,answers:l},', 'this.#U=await window.edukorsCommit({...this.#U,currentId:o,history:[...i,r],vars:n,answers:l}),')
new=new[:-1]+'}catch(error){console.warn("Edukors: step was not saved")}finally{this.edukorsBusy=false}}'
replace(old,new)
replace('this.#Y=new Texts(e),this.#W?.setTexts(this.#Y),this.#Se(),this.render()', 'this.#Y=new Texts(e),this.#W?.setTexts(this.#Y),this.#Se(),window.edukorsDraft?.(this.#U),this.render()')
replace('this.isDestroyed||this.onAdvance()}}const StepViews=', 'this.isDestroyed||(this.status==="failed"&&window.edukorsIsGradeNode?.(this.id)?window.edukorsJudgeFailed?.():this.onAdvance())}}const StepViews=')
# A failed generation must be retried, not skipped in a graded activity.
replace('get isReady(){return"ready"===this.status||"failed"===this.status}render(){return"loading"', 'get isReady(){return"ready"===this.status}render(){return"loading"')
a=s.index('#Ge(){const{vars:e}=this.#U,')
b=s.index('#Ze(e){',a)
replace(s[a:b], '#Ge(){return window.edukorsGrade?.()??null}')
target.write_text(s)
