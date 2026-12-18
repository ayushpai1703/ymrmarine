<?php
// Approved working taxonomy, with draft/indicative descriptions.
// Conversion and Reversion remain unclassified until operations confirms their purpose.
return [
 'bunker' => ['name'=>'Bunker surveys','parent'=>'bunker-survey','items'=>[
  'bunker-quantity-survey'=>['Bunker Quantity Survey (BQS)','Independent measurement of fuel delivered during bunkering.'],
  'rob-survey'=>['Remaining on Board (ROB) Survey','Establish the amount of fuel remaining aboard at the agreed time.'],
 ]],
 'acquisition'=>['name'=>'Vessel acquisition','parent'=>'pre-purchase-inspection','items'=>[
  'pre-purchase-inspection'=>['Pre-Purchase Inspection Survey','Independent technical assessment before vessel acquisition.'],
 ]],
 'cargo'=>['name'=>'Cargo surveys','parent'=>'cargo-survey','items'=>[
  'draft-survey'=>['Draft Survey','Estimate cargo weight from changes in vessel displacement, with relevant corrections.'],
  'tally-survey'=>['Tally Survey','Record cargo counts and relevant observations during handling.'],
  'ullage-survey'=>['Initial & Final Ullage Survey','Determine liquid cargo quantity using tank measurements at agreed stages.'],
  'pre-loading-cargo-condition'=>['Pre-Loading Cargo Condition Survey','Record cargo and packaging condition before loading.'],
  'cargo-contamination-water-ingress'=>['Cargo Contamination & Water Ingress Survey','Document suspected contamination or water-related damage and relevant evidence.'],
  'hold-inspection'=>['Hold Inspection','Assess accessible cargo hold condition and suitability within the agreed scope.'],
  'hold-cleanliness'=>['Hold Cleanliness Survey','Assess hold cleanliness and readiness for the intended cargo.'],
  'unsealing-of-hatches'=>['Unsealing of Hatches','Witness and document hatch seal condition and unsealing.'],
 ]],
 'operations'=>['name'=>'Cargo operations','parent'=>null,'items'=>[
  'loading-supervision'=>['Loading Supervision','Observe and document agreed loading activities.'],
  'discharge-supervision'=>['Discharge Supervision','Observe and document agreed discharge activities.'],
  'port-captaincy'=>['Port Captaincy','Operational coordination and oversight of agreed vessel and cargo activities.'],
 ]],
 'charter'=>['name'=>'Charter surveys','parent'=>null,'items'=>[
  'on-hire-survey'=>['On-Hire Survey','Record agreed bunker quantities and/or vessel condition at charter commencement.'],
  'off-hire-survey'=>['Off-Hire Survey','Record agreed bunker quantities and/or vessel condition at charter redelivery.'],
 ]],
 'technical'=>['name'=>'Vessel & technical inspections','parent'=>null,'items'=>[
  'condition-survey'=>['Condition Survey','Assess accessible structure, machinery and equipment within an agreed inspection scope.'],
  'crane-inspection'=>['Crane Inspection','Review cargo-handling crane condition within the agreed inspection scope.'],
  'grab-inspection'=>['Grab Inspection','Review cargo-handling grab condition within the agreed scope.'],
  'ultrasonic-thickness-survey'=>['Ultrasonic Thickness Survey','Measure material thickness using ultrasonic methods where applicable.'],
 ]],
 'claims'=>['name'=>'Damage & insurance surveys','parent'=>null,'items'=>[
  'damage-survey'=>['Damage Survey','Document observed damage, its extent and relevant circumstances.'],
  'pi-survey'=>['P&I Survey','Assess matters relevant to an agreed protection and indemnity insurance instruction.'],
 ]],
 'other'=>['name'=>'Additional surveys','parent'=>null,'items'=>[
  'conversion-survey'=>['Conversion Survey','Contact the operations team to confirm the survey scope.'],
  'reversion-survey'=>['Reversion Survey','Contact the operations team to confirm the survey scope.'],
 ]],
];
