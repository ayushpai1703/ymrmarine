<?php
// Illustrative content. No actual YMR assignment or recovery is represented.
return [
 'bunker-survey' => [
  'headline'=>'Every tonne matters.',
  'intro'=>'Bunker fuel is a major operating expense. Whether fuel is being delivered to a vessel or accounted for at a charter handover, an independently established quantity provides a basis for checking commercial records.',
  'question'=>'What does a difference of 20 tonnes mean?',
  'scenario'=>'Consider a vessel that orders 1,000 metric tonnes of marine fuel. The independently measured delivery is 980 metric tonnes. At an assumed fuel price of USD 600 per tonne, this difference represents USD 12,000 in illustrative exposure.',
  'example'=>['ordered'=>1000,'measured'=>980,'price'=>600],
  'caution'=>'Illustrative calculation only — not an actual YMR result, market quote, confirmed shortage or compensation claim. A discrepancy requires reconciliation against applicable measurements, tolerances and contractual terms.',
  'scope_intro'=>'Two related services answer different questions. One measures a transfer; the other establishes the quantity on board at a given time.',
  'methods'=>[
   ['slug'=>'bunker-quantity-survey','title'=>'Bunker Quantity Survey','question'=>'How much fuel was delivered?','context'=>'During fuel supply','description'=>'Establish the quantity transferred during bunkering using the agreed measurement basis. Compare the result with delivery documentation and record relevant observations.','points'=>['Delivery quantities','Applicable measurements','Delivery documentation']],
   ['slug'=>'rob-survey','title'=>'Remaining on Board Survey','question'=>'How much fuel is on board?','context'=>'At a specified point in time','description'=>'Establish remaining fuel quantities for charter handovers or other instructed checks. Additional verification can be scoped according to the client’s instruction and agreed access.','points'=>['Onboard fuel quantities','Relevant tank records','Quantity reconciliation']],
  ],
  'stages'=>[
   ['Before attendance','Agree the scope and measurement basis','Confirm vessel, location, timing, fuel grade and whether the instruction concerns delivered fuel or remaining-on-board quantities.','Instruction details and relevant documents'],
   ['During attendance','Observe and establish quantities','Review available records and witness or perform applicable measurement activities under the agreed scope. The appropriate method depends on the location, equipment and instruction.','Measurement observations and supporting records'],
   ['Reconciliation','Compare the figures','Review the available quantity figures and relevant adjustments. Document differences, limitations and supporting information rather than assuming a discrepancy proves a loss.','Quantity reconciliation and observations'],
   ['After attendance','Provide an evidence-based report','Record the findings, measurement basis, relevant supporting documents and any unresolved discrepancies for commercial review.','Documented findings for the instructing party'],
  ],
  'outputs'=>[
   ['Quantity record','Measured or calculated fuel quantities and the basis used.'],
   ['Supporting documentation','Relevant readings, observations and available records.'],
   ['Discrepancy notes','Any differences or limitations requiring review.'],
  ],
  'source'=>'https://ymrmarine.com/service.php?slug=bunker-survey',
 ],
];
