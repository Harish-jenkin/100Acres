$base = "http://127.0.0.1:8000/api/v1"
function J($o) { $o | ConvertTo-Json -Depth 5 }

# 1. Register owner
$body = @{name="Test Owner"; email="testowner2@100acres.test"; mobile="9812345678"; password="Secret@1234"; role="owner"; terms=$true} | ConvertTo-Json
$reg = Invoke-RestMethod -Uri "$base/auth/register" -Method Post -ContentType "application/json" -Body $body
$tok = $reg.data.token
$hdr = @{Authorization="Bearer $tok"}
Write-Output "1) register ok, role=$($reg.data.user.role)"

# 2. Create draft + steps
$draft = Invoke-RestMethod -Uri "$base/properties" -Method Post -Headers $hdr -ContentType "application/json" -Body (@{transaction_type="sell"} | ConvertTo-Json)
$propId = $draft.data.property.id
Write-Output "2) draft id=$propId status=$($draft.data.property.status)"

$cats = Invoke-RestMethod "$base/categories"
$apt = ($cats.data | Where-Object slug -eq "apartment-flat").id
$locs = Invoke-RestMethod "$base/localities?city_id=1"
$locId = $locs.data[0].id

Invoke-RestMethod -Uri "$base/properties/$propId/steps/1" -Method Put -Headers $hdr -ContentType "application/json" -Body (@{transaction_type="sell"} | ConvertTo-Json) | Out-Null
Invoke-RestMethod -Uri "$base/properties/$propId/steps/2" -Method Put -Headers $hdr -ContentType "application/json" -Body (@{property_category_id=$apt} | ConvertTo-Json) | Out-Null
$s3 = Invoke-RestMethod -Uri "$base/properties/$propId/steps/3" -Method Put -Headers $hdr -ContentType "application/json" -Body (@{city_id=1; locality_id=$locId} | ConvertTo-Json)
Write-Output "3) title after step 3: $($s3.data.property.title)"
Invoke-RestMethod -Uri "$base/properties/$propId/steps/4" -Method Put -Headers $hdr -ContentType "application/json" -Body (@{bhk=3; bathrooms=2; area_value=1200; area_unit="sqft"; furnishing="semi_furnished"; age_band="0_1"; facing="east"} | ConvertTo-Json) | Out-Null
Invoke-RestMethod -Uri "$base/properties/$propId/steps/5" -Method Put -Headers $hdr -ContentType "application/json" -Body (@{price=5500000; price_negotiable=$true} | ConvertTo-Json) | Out-Null
Invoke-RestMethod -Uri "$base/properties/$propId/steps/8" -Method Put -Headers $hdr -ContentType "application/json" -Body (@{description="Spacious 3 BHK apartment in a gated community with lift, parking and power backup near all daily amenities."} | ConvertTo-Json) | Out-Null
Invoke-RestMethod -Uri "$base/properties/$propId/steps/9" -Method Put -Headers $hdr -ContentType "application/json" -Body (@{contact_name="Test Owner"; contact_mobile="9812345678"} | ConvertTo-Json) | Out-Null

# submit without image -> should fail 422
try {
    Invoke-RestMethod -Uri "$base/properties/$propId/submit" -Method Post -Headers $hdr | Out-Null
    Write-Output "4) UNEXPECTED: submitted without image"
} catch { Write-Output "4) correctly blocked submit without image (422)" }

# 3. Login admin and approve a seeded pending property
$adminBody = @{email="admin@100acres.test"; password="Admin@12345"} | ConvertTo-Json
$admin = Invoke-RestMethod -Uri "$base/auth/login" -Method Post -ContentType "application/json" -Body $adminBody
$ahdr = @{Authorization="Bearer $($admin.data.token)"}
$queue = Invoke-RestMethod -Uri "$base/admin/properties" -Headers $ahdr
Write-Output "5) admin queue count=$($queue.meta.total)"
$pendingId = $queue.data[0].id
$appr = Invoke-RestMethod -Uri "$base/admin/properties/$pendingId/approve" -Method Post -Headers $ahdr
Write-Output "6) approved property $($pendingId), status=$($appr.data.property.status)"

# 4. Buyer saves + enquires
$buyerBody = @{email="buyer@100acres.test"; password="Buyer@12345"} | ConvertTo-Json
$buyer = Invoke-RestMethod -Uri "$base/auth/login" -Method Post -ContentType "application/json" -Body $buyerBody
$bhdr = @{Authorization="Bearer $($buyer.data.token)"}
Invoke-RestMethod -Uri "$base/properties/$pendingId/save" -Method Post -Headers $bhdr | Out-Null
$saved = Invoke-RestMethod -Uri "$base/saved-properties" -Headers $bhdr
Write-Output "7) buyer saved count=$($saved.meta.total)"
$enq = Invoke-RestMethod -Uri "$base/properties/$pendingId/enquiries" -Method Post -Headers $bhdr -ContentType "application/json" -Body (@{name="Anitha"; mobile="9666666666"; message="Interested, please call"} | ConvertTo-Json)
Write-Output "8) enquiry created status=$($enq.data.enquiry.status)"

# owner sees enquiry
$ownEnq = Invoke-RestMethod -Uri "$base/advertiser/enquiries" -Headers $hdr
Write-Output "9) owner enquiries=$($ownEnq.meta.total)"

# 5. Search by intent + filters
$r = Invoke-RestMethod "$base/properties/search?intent=pg"
Write-Output "10) PG search total=$($r.meta.total)"
$r2 = Invoke-RestMethod "$base/properties/search?intent=buy&sort=price_low"
Write-Output "11) buy sorted first price=$($r2.data[0].price)"

# 6. Buyer stats
$st = Invoke-RestMethod -Uri "$base/dashboard/stats" -Headers $bhdr
Write-Output "12) buyer stats saved=$($st.data.stats.saved_properties) enquiries=$($st.data.stats.my_enquiries)"

# admin stats
$ast = Invoke-RestMethod -Uri "$base/admin/stats" -Headers $ahdr
Write-Output "13) admin pending=$($ast.data.stats.pending_properties) approved=$($ast.data.stats.approved_properties)"

Write-Output "ALL SMOKE TESTS DONE"
