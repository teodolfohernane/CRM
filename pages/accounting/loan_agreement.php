<?php
require_once '../../config/db_connect.php';
include 'includes/header.php';

// Validate id
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id <= 0) {
	http_response_code(400);
	echo '<div class="p-6 text-red-600">Invalid request.</div>';
	exit;
}

// Fetch loan request and corresponding loan data
$stmt = $conn->prepare("SELECT lr.*, u.name AS driver_name, l.* FROM tblloan_requests lr 
                       LEFT JOIN tbluser u ON lr.driver_id = u.id 
                       LEFT JOIN tblloans l ON l.loan_number = CONCAT('REQ-', lr.id)
                       WHERE lr.id = ?");
$stmt->execute([$id]);
$loan = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$loan) {
	http_response_code(404);
	echo '<div class="p-6 text-red-600">Loan request not found.</div>';
	exit;
}

function resolve_sig_src($val) {
	if (!$val) return '';
	if (preg_match('/^uploads\//i', $val)) return '../../' . $val;
	return $val; // data URL or absolute
}
function h($v) { return htmlspecialchars($v ?? ''); }
function money_fmt($n) { return '$' . number_format((float)$n, 2); }
?>

<div id="agreementRoot" class="max-w-4xl mx-auto bg-white rounded-2xl shadow-xl p-6 mt-6 mb-10">
	<div class="flex items-center justify-center mb-3">
		<img src="../../media/assetlogo-removebg-preview.png" alt="Asset Transport" style="height:60px;width:auto;" />
	</div>
	<div class="text-center mb-2" style="text-transform:uppercase;letter-spacing:0.05em;">
		<div class="text-lg font-bold text-gray-800">Loan Agreement</div>
	</div>
	<div class="flex items-center justify-between mb-6">
		<div class="text-sm text-gray-600"></div>
		<div class="text-right text-sm text-gray-700">
			<span class="font-semibold">Loan Number:</span>
			<span class="no-print">
				<input type="text" id="loan_number_input" value="<?php echo 'LR-' . (int)$loan['id']; ?>" class="border-b border-gray-400 outline-none px-2 py-0.5" style="min-width:180px;" />
			</span>
			<span class="print-only" id="loan_number_print" style="display:none;"><?php echo 'LR-' . (int)$loan['id']; ?></span>
		</div>
	</div>

	<div class="text-sm text-gray-800 leading-relaxed mb-4">
		<p>This Loan Agreement is made on <span class="inline-block min-w-[160px] border-b border-gray-400">&nbsp;<?php echo h(date('Y-m-d')); ?>&nbsp;</span> between:</p>
		<p class="mt-1"><span class="font-semibold">Lender:</span> Asset Transport LLC &amp; Lampugnano Trucking LLC</p>
		<p><span class="font-semibold">Borrower:</span> <?php echo h(($loan['full_name'] ?: $loan['driver_name']) . ' (' . ($loan['company'] ?: 'company') . ')'); ?></p>
		<p><span class="font-semibold">Purpose of Loan:</span> <?php echo h($loan['loan_purpose']); ?> (VIN: <?php echo h($loan['truck_id']); ?>)</p>
	</div>

	<div class="text-sm text-gray-800 leading-relaxed mb-4">
		<div class="font-semibold mb-1">Loan Details</div>
		<div class="grid grid-cols-2 gap-x-4 gap-y-1">
			<div>Loan Amount: <span class="inline-block min-w-[120px] border-b border-gray-400 align-bottom">&nbsp;<?php echo money_fmt($loan['loan_amount']); ?>&nbsp;</span></div>
			<div>Interest Rate: <span class="inline-block min-w-[120px] border-b border-gray-400 align-bottom">&nbsp;<?php echo h($loan['interest_rate'] ?? 0); ?>%&nbsp;</span></div>
			<div>Terms: <span class="inline-block min-w-[120px] border-b border-gray-400 align-bottom">&nbsp;<?php echo h($loan['terms'] ?? 0); ?> weeks&nbsp;</span></div>
			<div>Weekly Payment: <span class="inline-block min-w-[120px] border-b border-gray-400 align-bottom">&nbsp;<?php echo money_fmt($loan['weekly_payment'] ?? 0); ?>&nbsp;</span></div>
			<div>Repayment Amount: <span class="inline-block min-w-[120px] border-b border-gray-400 align-bottom">&nbsp;<?php echo money_fmt($loan['payback_amount'] ?? $loan['loan_amount']); ?>&nbsp;</span></div>
			<div>First Payment Date: <span class="inline-block min-w-[120px] border-b border-gray-400 align-bottom">&nbsp;<?php echo h($loan['first_payment_date'] ?? ''); ?>&nbsp;</span></div>
			<div>Repayment Due Date: <span class="inline-block min-w-[120px] border-b border-gray-400 align-bottom">&nbsp;<?php echo h($loan['repayment_due_date'] ?? ''); ?>&nbsp;</span></div>
			<?php if (!empty($loan['collateral'])): ?>
			<div>Collateral: <span class="inline-block min-w-[120px] border-b border-gray-400 align-bottom">&nbsp;<?php echo h($loan['collateral']); ?>&nbsp;</span></div>
			<?php endif; ?>
		</div>
	</div>

	<div class="text-sm text-gray-800 leading-relaxed mb-4">
		<div class="font-semibold mb-1">Terms</div>
		<p>The Loan includes a <?php echo h($loan['interest_rate'] ?? 0); ?>% interest rate, making the total repayment amount
			<span class="no-print inline-block border-b border-gray-400 align-bottom min-w-[160px] ml-1"><input id="term_total_repayment" type="text" class="w-full outline-none px-2 py-0.5" placeholder="$0.00" value="<?php echo money_fmt($loan['payback_amount'] ?? $loan['loan_amount']); ?>" /></span>
			<span class="print-only" id="term_total_repayment_print" style="display:none;"></span>.
		</p>
		<p>The loan will be repaid over <?php echo h($loan['terms'] ?? 0); ?> weeks with weekly payments of <?php echo money_fmt($loan['weekly_payment'] ?? 0); ?> starting from <?php echo h($loan['first_payment_date'] ?? ''); ?>.</p>
		<p><span class="font-semibold">Repayment Agreement:</span>
			<span class="no-print inline-block border-b border-gray-400 align-bottom min-w-[140px]"><input id="term_repayer_name" type="text" class="w-full outline-none px-2 py-0.5" placeholder="Name" value="<?php echo h($loan['full_name'] ?: $loan['driver_name']); ?>" /></span>
			<span class="print-only" id="term_repayer_name_print" style="display:none;"></span>
			, on behalf of
			<span class="no-print inline-block border-b border-gray-400 align-bottom min-w-[180px]"><input id="term_company" type="text" class="w-full outline-none px-2 py-0.5" placeholder="Company" value="<?php echo h($loan['company']); ?>" /></span>
			<span class="print-only" id="term_company_print" style="display:none;"></span>
			, agrees to pay the full debt on
			<span class="no-print inline-block border-b border-gray-400 align-bottom min-w-[140px]"><input id="term_full_debt_date" type="date" class="w-full outline-none px-2 py-0.5" value="<?php echo h($loan['repayment_due_date'] ?? ''); ?>" /></span>
			<span class="print-only" id="term_full_debt_date_print" style="display:none;"></span>.
		</p>
		<p><span class="font-semibold">Payment Schedule:</span> Weekly payments of <?php echo money_fmt($loan['weekly_payment'] ?? 0); ?> are due every week starting from <?php echo h($loan['first_payment_date'] ?? ''); ?> until the full amount of <?php echo money_fmt($loan['payback_amount'] ?? $loan['loan_amount']); ?> is paid.</p>
		<p><span class="font-semibold">Interest Calculation:</span> Simple interest of <?php echo h($loan['interest_rate'] ?? 0); ?>% is calculated on the principal amount of <?php echo money_fmt($loan['loan_amount']); ?> for the entire term of <?php echo h($loan['terms'] ?? 0); ?> weeks.</p>
		<p>Fees: All loan-related fees, including late fees and other acquired fees, will be added to the balance of the loan.</p>
		<p>If the loan is not paid by the due date, the interest rate will increase an additional 10% simple interest compounded daily until the Loan is paid off. All loans must be paid within a 30-day grace period.</p>
		<p>If the loan is not paid within the 30-day grace period, a lien will be applied and/or collateral will be surrendered to Asset Transport LLC &amp; Lampugnano Trucking LLC.</p>
		<p><span class="font-semibold">Early Repayment:</span> The borrower may pay off the entire loan amount at any time without penalty.</p>
	</div>

	<div class="text-sm text-gray-800 leading-relaxed mb-4">
		<div class="font-semibold mb-1">Collateral:</div>
		<?php if (!empty($loan['collateral'])): ?>
		<p>In case of non-payment, the following will be used as collateral: <?php echo h($loan['collateral']); ?>.</p>
		<?php else: ?>
		<p>In case of non-payment, the following will be used as collateral: Approved loads that are not yet paid out for the upcoming settlement.</p>
		<?php endif; ?>
		<p>Any and all fees will be added to the balance of the loan.</p>
		<p>Early repayment is allowed without penalties.</p>
	</div>

	<div class="text-sm text-gray-800 leading-relaxed mb-4">
		<div class="font-semibold mb-1">Debt Collection</div>
		<p>Lampugnano Trucking LLC and Asset Transport LLC will collect the debt through available settlement options.</p>
	</div>

	<div class="text-sm text-gray-800 leading-relaxed mb-4">
		<div class="font-semibold mb-1">Signatures</div>
		<p>By signing below, both parties agree to the terms of this Loan Agreement.</p>
	</div>

	<div class="space-y-6">
		<div>
			<div class="font-semibold mb-1">Lender:</div>
			<div class="mb-3">Lampugnano Trucking LLC<br/>CEO: Joseph Lampugnano</div>
			<div class="flex items-start gap-8">
				<div>
					<div class="no-print">
						<canvas id="sig_lamp_canvas" style="width:280px;height:110px;border:1px solid #ccc;border-radius:6px;background:#fff;"></canvas>
						<div class="mt-2 flex gap-2">
							<button type="button" id="sig_lamp_clear" class="px-2 py-1 text-xs rounded bg-rose-600 text-white hover:bg-rose-700">Clear</button>
							<label class="px-2 py-1 text-xs rounded bg-indigo-600 text-white hover:bg-indigo-700 cursor-pointer">Upload<input type="file" id="sig_lamp_upload" accept="image/png,image/jpeg" class="hidden"></label>
						</div>
					</div>
					<img id="sig_lamp_img" alt="Signature" style="max-width:280px;max-height:110px;border-bottom:1px solid #ccc;display:none;" />
					<input type="hidden" id="sig_lamp_data">
				</div>
				<div>
					<div>Date: <span class="inline-block min-w-[160px] border-b border-gray-400 align-bottom no-print">&nbsp;<input type="date" id="sig_lamp_date" class="no-print" style="border:none;outline:none;"/>&nbsp;</span><span class="print-date" id="sig_lamp_date_print"></span></div>
				</div>
			</div>
		</div>

		<div>
			<div class="mb-3">Asset Transport LLC<br/>CEO: Mikhail Daniels</div>
			<div class="flex items-start gap-8">
				<div>
					<div class="no-print">
						<canvas id="sig_asset_canvas" style="width:280px;height:110px;border:1px solid #ccc;border-radius:6px;background:#fff;"></canvas>
						<div class="mt-2 flex gap-2">
							<button type="button" id="sig_asset_clear" class="px-2 py-1 text-xs rounded bg-rose-600 text-white hover:bg-rose-700">Clear</button>
							<label class="px-2 py-1 text-xs rounded bg-indigo-600 text-white hover:bg-indigo-700 cursor-pointer">Upload<input type="file" id="sig_asset_upload" accept="image/png,image/jpeg" class="hidden"></label>
						</div>
					</div>
					<img id="sig_asset_img" alt="Signature" style="max-width:280px;max-height:110px;border-bottom:1px solid #ccc;display:none;" />
					<input type="hidden" id="sig_asset_data">
				</div>
				<div>
					<div>Date: <span class="inline-block min-w-[160px] border-b border-gray-400 align-bottom no-print">&nbsp;<input type="date" id="sig_asset_date" class="no-print" style="border:none;outline:none;"/>&nbsp;</span><span class="print-date" id="sig_asset_date_print"></span></div>
				</div>
			</div>
		</div>

		<div>
			<div class="font-semibold mb-1">Borrower:</div>
			<div class="mb-1"><?php echo h($loan['full_name'] ?: $loan['driver_name']); ?></div>
			<div class="flex items-start gap-8">
				<div>
					<?php $bs = resolve_sig_src($loan['borrower_signature']); ?>
					<?php if ($bs): ?>
						<img src="<?php echo $bs; ?>" alt="Borrower Signature" style="max-width:280px;max-height:110px;border-bottom:1px solid #ccc;" />
					<?php else: ?>
						<div style="width:280px;height:110px;border-bottom:1px solid #ccc;"></div>
					<?php endif; ?>
				</div>
				<div>
					<div>Date: <span class="inline-block min-w-[160px] border-b border-gray-400 align-bottom">&nbsp;<?php echo h($loan['borrower_date']); ?>&nbsp;</span></div>
				</div>
			</div>
		</div>
	</div>

	<div class="mt-6 text-sm text-gray-800">
		<label class="inline-flex items-center gap-2 mr-4 px-3 py-2 border rounded-lg bg-gray-50 shadow-sm">
			<input type="checkbox" class="no-print strong-check" id="chk_settlements"><span>Settlements</span>
		</label>
		<label class="inline-flex items-center gap-2 mr-4 px-3 py-2 border rounded-lg bg-gray-50 shadow-sm">
			<input type="checkbox" class="no-print strong-check" id="chk_collateral"><span>Collateral</span>
		</label>
		<label class="inline-flex items-center gap-2 mr-4 px-3 py-2 border rounded-lg bg-gray-50 shadow-sm">
			<input type="checkbox" class="no-print strong-check" id="chk_lien"><span>Lien</span>
		</label>
	</div>

	<div class="flex items-center justify-end gap-3 no-print mt-4">
		<a href="loan_requests.php" class="px-4 py-2 rounded-lg text-sm font-semibold bg-gray-100 text-gray-700 hover:bg-gray-200">Back</a>
		<button type="button" id="btn_save_agreement" class="px-4 py-2 rounded-lg text-sm font-semibold bg-amber-600 text-white hover:bg-amber-700 shadow ring-2 ring-amber-200">Save Agreement</button>
		<button type="button" id="btn_prepare_print" class="px-4 py-2 rounded-lg text-sm font-semibold bg-emerald-600 text-white hover:bg-emerald-700 shadow ring-2 ring-emerald-200">Apply & Prepare</button>
		<button onclick="window.print()" class="px-4 py-2 rounded-lg text-sm font-semibold bg-blue-600 text-white hover:bg-blue-700 flex items-center gap-2 shadow ring-2 ring-blue-200">
			<i class="fas fa-print"></i>
			<span>Print Agreement</span>
		</button>
	</div>
</div>

<style>
@media print {
	.no-print { display:none !important; }
	.print-only { display:inline !important; }
	body { background:#fff; }
	body * { visibility: hidden; }
	#agreementRoot, #agreementRoot * { visibility: visible; }
	#agreementRoot { position: absolute; left: 0; top: 0; width: 100%; box-shadow: none !important; }
	
	/* Hide browser headers and footers */
	@page {
		margin: 0;
		size: A4;
	}
	
	/* Ensure exact color reproduction */
	* {
		-webkit-print-color-adjust: exact !important;
		print-color-adjust: exact !important;
	}
}
.min-w-\[160px\]{min-width:160px}
.min-w-\[140px\]{min-width:140px}
.print-only{display:none}
</style>

<script src="https://cdn.jsdelivr.net/npm/signature_pad@4.1.7/dist/signature_pad.umd.min.js"></script>
<script>
(function(){
	var requestId = <?php echo (int)$loan['id']; ?>;
	function setupPad(canvasId, clearId, uploadId, imgId, hiddenId){
		var canvas = document.getElementById(canvasId);
		var pad = canvas ? new SignaturePad(canvas, { backgroundColor:'#fff', penColor:'#000' }) : null;
		function resize(){ if(!canvas) return; var ratio=Math.max(window.devicePixelRatio||1,1); var rect=canvas.getBoundingClientRect(); canvas.width=rect.width*ratio; canvas.height=rect.height*ratio; canvas.getContext('2d').scale(ratio,ratio);} resize();
		window.addEventListener('resize', function(){ resize(); pad && pad.clear(); });
		document.getElementById(clearId)?.addEventListener('click', function(){ pad && pad.clear(); document.getElementById(imgId).style.display='none'; });
		document.getElementById(uploadId)?.addEventListener('change', function(){ var f=this.files&&this.files[0]; if(!f) return; if(!/^image\/(png|jpe?g)$/i.test(f.type)){ alert('Please select PNG or JPG'); this.value=''; return;} var reader=new FileReader(); reader.onload=function(e){ try{ pad && pad.fromDataURL(e.target.result);}catch(_){} }; reader.readAsDataURL(f); });
		return pad;
	}
	var padLamp = setupPad('sig_lamp_canvas','sig_lamp_clear','sig_lamp_upload','sig_lamp_img','sig_lamp_data');
	var padAsset = setupPad('sig_asset_canvas','sig_asset_clear','sig_asset_upload','sig_asset_img','sig_asset_data');
	function toImg(pad, imgId, hiddenId){ if(!pad) return ''; var data = pad.isEmpty()? '' : pad.toDataURL('image/png'); if(data){ var img=document.getElementById(imgId); img.src = data; img.style.display='block'; document.getElementById(hiddenId).value = data; } return data; }
	function syncDates(){ var ld=document.getElementById('sig_lamp_date'); var ad=document.getElementById('sig_asset_date'); document.getElementById('sig_lamp_date_print').textContent = ld && ld.value ? ld.value : ''; document.getElementById('sig_asset_date_print').textContent = ad && ad.value ? ad.value : ''; }
	function syncTerms(){ var vLoan=document.getElementById('loan_number_input').value||''; document.getElementById('loan_number_print').textContent=vLoan; document.getElementById('term_total_repayment_print').textContent=document.getElementById('term_total_repayment').value||''; document.getElementById('term_repayer_name_print').textContent=document.getElementById('term_repayer_name').value||''; document.getElementById('term_company_print').textContent=document.getElementById('term_company').value||''; document.getElementById('term_full_debt_date_print').textContent=document.getElementById('term_full_debt_date').value||''; }
	document.getElementById('btn_prepare_print').addEventListener('click', function(){ toImg(padLamp,'sig_lamp_img','sig_lamp_data'); toImg(padAsset,'sig_asset_img','sig_asset_data'); syncDates(); syncTerms(); alert('Signatures applied. You can print now.'); });
	
	// Simple print function that maintains exact format
	document.querySelector('button[onclick="window.print()"]').onclick = function(e) {
		e.preventDefault();
		
		// Temporarily change page title for printing
		var originalTitle = document.title;
		document.title = 'Loan Agreement';
		
		// Use the original print function
		window.print();
		
		// Restore original title after a short delay
		setTimeout(function() {
			document.title = originalTitle;
		}, 1000);
	};
	
	// Save lender-only data and agreement number; does not alter core loan number
	document.getElementById('btn_save_agreement').addEventListener('click', async function(){
		var lampData = toImg(padLamp,'sig_lamp_img','sig_lamp_data');
		var assetData = toImg(padAsset,'sig_asset_img','sig_asset_data');
		var payload = new URLSearchParams();
		payload.set('id', String(requestId));
		payload.set('agreement_number', document.getElementById('loan_number_input').value || '');
		payload.set('lamp_signature', lampData || document.getElementById('sig_lamp_data').value || '');
		payload.set('lamp_date', document.getElementById('sig_lamp_date').value || '');
		payload.set('asset_signature', assetData || document.getElementById('sig_asset_data').value || '');
		payload.set('asset_date', document.getElementById('sig_asset_date').value || '');
		try {
			var res = await fetch('ajax/save_agreement.php', { method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body: payload.toString() });
			var data = await res.json();
			if (!data.success) throw new Error(data.message||'Failed');
			alert('Agreement saved. Note: this saves the agreement number and lender signatures only; it does not change the core loan record.');
		} catch(err) { alert('Save failed: ' + err.message); }
	});
})();
</script>

