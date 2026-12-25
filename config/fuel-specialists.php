<?php
// Local editorial drafts. Confirm scope, evidence and photos before publishing.
return [
 'bunker-quantity-survey' => [
  'name'=>'Bunker Quantity Survey (BQS)', 'short'=>'BQS', 'image'=>'bunkersurvey.jpg',
  'tagline'=>'Independent verification of fuel delivered during bunkering.',
  'headline'=>'Know what was delivered.',
  'overview'=>'Fuel delivery is a commercial transaction as well as a vessel operation. A bunker quantity survey records relevant measurements and delivery information, helping the parties reconcile the amount supplied against the available evidence.',
  'scope'=>[
   ['Delivery quantities','Review the quantity transferred using the agreed measurement basis.'],
   ['Delivery records','Review relevant bunker delivery and measurement documents where available.'],
   ['Transfer observation','Record relevant observations during the agreed attendance window.'],
   ['Reconciliation','Compare available figures and document discrepancies or limitations.'],
   ['Sampling attendance','Witness sampling only when included in the agreed scope.'],
  ],
  'process'=>[
   ['Before delivery','Establish the instruction, available records and agreed measurement basis.'],
   ['During delivery','Observe relevant activities and record available measurement evidence.'],
   ['After delivery','Compare relevant figures and record the findings and limitations.'],
  ],
  'evidence'=>[
   ['What is expected?','Order details, fuel grade and relevant starting records.','A documented basis for the delivery assessment.'],
   ['What is observed?','Applicable measurement records and transfer observations.','A contemporaneous record of the agreed attendance.'],
   ['What can be reconciled?','Delivery documentation and relevant quantity findings.','A comparison of the available evidence, including any unresolved differences.'],
  ],
  'deliverables'=>['Delivery quantity findings','Relevant measurement and delivery records','Reconciliation notes and limitations'],
  'clients'=>['Shipowners and operators','Charterers','Fuel buyers and suppliers','Claims teams'],
  'checklist'=>['Vessel and IMO number','Port, ETA and expected delivery window','Fuel grade and expected quantity','Available order and delivery records','Requested attendance scope'],
  'faq'=>[
   ['How does BQS differ from an ROB survey?','BQS focuses on a delivery transaction, while an ROB survey establishes the amount of fuel on board at a defined time.'],
   ['Does a difference establish a fuel shortage?','Not by itself. The relevant measurement basis, records, limitations and contractual requirements need to be considered.'],
   ['Does BQS include fuel quality testing?','Sampling attendance may be agreed separately. Laboratory testing and its scope must be confirmed with the team.'],
  ],
 ],
 'rob-survey'=>[
  'name'=>'Remaining on Board (ROB) Survey','short'=>'ROB','image'=>'fuel/vessel-reference.jpg',
  'tagline'=>'Independent verification of vessel fuel inventory at an agreed time.',
  'headline'=>'Know what remains.',
  'overview'=>'A remaining on board survey establishes a dated record of the fuel retained aboard a vessel. The findings can support handover, inventory reconciliation and commercial discussions between parties, with quantities presented by relevant fuel grade.',
  'scope'=>[
   ['Inventory verification','Establish the quantities on board within the agreed scope.'],
   ['Fuel grade identification','Distinguish the relevant grades using available records.'],
   ['Supporting records','Review relevant tank and inventory documentation where available.'],
   ['Quantity reconciliation','Record discrepancies between available figures and explain limitations.'],
  ],
  'process'=>[
   ['Confirm the reference time','Agree vessel, location, attendance timing and purpose.'],
   ['Record the inventory','Review available records and observe or perform agreed measurement activities.'],
   ['Review and report','Present quantities by fuel grade with relevant evidence and limitations.'],
  ],
  'deliverables'=>['Dated fuel inventory by grade','Relevant measurement records','Findings and limitations for commercial review'],
  'clients'=>['Shipowners and operators','Charterers','Vessel managers','Commercial and claims teams'],
  'checklist'=>['Vessel and IMO number','Port and reference time','Reason for inventory verification','Known fuel grades','Available inventory and tank records'],
  'faq'=>[
   ['When is an ROB survey useful?','At agreed vessel handover or redelivery, or when an independent inventory record is needed.'],
   ['Does ROB establish how much fuel was delivered?','Not on its own. ROB is a snapshot of remaining inventory. Delivery verification needs the relevant delivery evidence.'],
   ['Can quantities be reported by grade?','Yes, where the grades and their relevant quantities can be established within the agreed scope.'],
  ],
 ],
];
