@php
    $fa = $lang === 'fa';
    $t = [
        'title'    => ['fa' => 'مدل خط', 'en' => 'Line model'],
        'sub'      => ['fa' => 'قطعات روی این خط و سرهای بازی که هنوز به چیزی وصل نیستند',
                       'en' => 'The components on this line and the ends not yet connected to anything'],
        'back'     => ['fa' => 'بازگشت به فهرست خطوط', 'en' => 'Back to the line register'],
        'geometry' => ['fa' => 'جهت‌گیری و هندسه', 'en' => 'Orientation & geometry'],
        'modelFrame' => ['fa' => 'فریم مدل پروژه', 'en' => 'Project model frame'],
        'frameNone' => ['fa' => 'فریم مختصات پروژه هنوز تعریف نشده است؛ جهت‌گیری بدون فریم صریح قابل ثبت نیست.', 'en' => 'No project coordinate frame is defined yet; orientation cannot be saved without an explicit frame.'],
        'frameRevision' => ['fa' => 'بازنگری فریم', 'en' => 'Frame revision'],
        'frameOrigin' => ['fa' => 'شرح صریح مبدأ مختصات مدل', 'en' => 'Explicit model-coordinate origin description'],
        'frameAxes' => ['fa' => 'دست‌راست: X=شرق، Y=شمال، Z=بالا · واحد MM', 'en' => 'Right-handed: X=Easting, Y=Northing, Z=Up · unit MM'],
        'frameHelp' => ['fa' => 'شرح مبدأ باید مشخص کند مختصات نسبت به چه مبنای پروژه‌ای ثبت می‌شوند؛ سامانه مبدأ جغرافیایی یا نقطه‌ای را حدس نمی‌زند.', 'en' => 'Describe the project datum for these coordinates; the system does not infer a geographic datum or origin point.'],
        'frameSave' => ['fa' => 'ثبت/بازنگری فریم', 'en' => 'Save/revise frame'],
        'poseForm' => ['fa' => 'ثبت جهت‌گیری دستی (درجه)', 'en' => 'Record manual orientation (degrees)'],
        'trianglePoseForm' => ['fa' => 'ثبت مثلث بُعددار run/rise', 'en' => 'Record a dimensioned run/rise triangle'],
        'triangleHelp' => ['fa' => 'آزیموت صفحه و رول صریح‌اند و حدس زده نمی‌شوند. run افقی و نامنفی در جهت آزیموت است؛ rise در راستای +Z علامت‌دار است. میل از atan2(rise, run) محاسبه می‌شود. همهٔ طول‌ها mm هستند. هیپوتنوز اندازه‌گیری‌شده اختیاری است؛ residual برابر measured − hypot(run, rise) فقط گزارش می‌شود، نه PASS/FAIL.', 'en' => 'Plane azimuth and roll are explicit and never inferred. Horizontal run is non-negative along azimuth; rise is signed along +Z. Inclination is atan2(rise, run). Lengths are in mm. A measured hypotenuse is optional; measured − hypot(run, rise) is reported as a raw residual, not PASS/FAIL.'],
        'azimuth' => ['fa' => 'آزیموت α', 'en' => 'Azimuth α'],
        'triangleAzimuth' => ['fa' => 'آزیموت صفحه α', 'en' => 'Plane azimuth α'],
        'inclination' => ['fa' => 'میل ε', 'en' => 'Inclination ε'],
        'roll' => ['fa' => 'رول ρ', 'en' => 'Roll ρ'],
        'run' => ['fa' => 'run افقی (mm)', 'en' => 'Horizontal run (mm)'],
        'rise' => ['fa' => 'rise علامت‌دار در +Z (mm)', 'en' => 'Signed rise along +Z (mm)'],
        'measuredHypotenuse' => ['fa' => 'هیپوتنوز اندازه‌گیری‌شده، اختیاری (mm)', 'en' => 'Measured hypotenuse, optional (mm)'],
        'calculatedHypotenuse' => ['fa' => 'هیپوتنوز محاسبه‌شده', 'en' => 'Calculated hypotenuse'],
        'triangleRaw' => ['fa' => 'ورودی خام مثلث و روش محاسبه', 'en' => 'Raw triangle input and calculation provenance'],
        'triangleResidual' => ['fa' => 'باقیماندهٔ خام closure', 'en' => 'Raw closure residual'],
        'residualUnassessed' => ['fa' => 'UNASSESSED — قاعدهٔ تلرانس پذیرش مهندسی تعریف نشده است.', 'en' => 'UNASSESSED — no engineering acceptance tolerance is defined.'],
        'anchorE' => ['fa' => 'لنگر: Easting (mm)', 'en' => 'Anchor: Easting (mm)'],
        'anchorN' => ['fa' => 'لنگر: Northing (mm)', 'en' => 'Anchor: Northing (mm)'],
        'anchorZ' => ['fa' => 'لنگر: ارتفاع (mm)', 'en' => 'Anchor: elevation (mm)'],
        'poseSave' => ['fa' => 'ثبت بازنگری جهت‌گیری', 'en' => 'Save pose revision'],
        'poseNone' => ['fa' => 'هنوز جهت‌گیری دستی ثبت نشده است.', 'en' => 'No manual pose has been recorded.'],
        'poseRevision' => ['fa' => 'بازنگری جهت‌گیری', 'en' => 'Pose revision'],
        'geometryStatus' => ['fa' => 'وضعیت هندسه', 'en' => 'Geometry status'],
        'geometryUnsupported' => ['fa' => 'پروفیل هندسی این نوع قطعه هنوز پشتیبانی نمی‌شود؛ مختصات یا محور حدس زده نمی‌شود.', 'en' => 'This component type has no supported geometry profile yet; coordinates and axes are not guessed.'],
        'elbowStandard' => ['fa' => 'استاندارد بُعدی زانویی', 'en' => 'Elbow dimensional standard'],
        'elbowStandardHelp' => ['fa' => 'B16.9 برای زانویی BW شعاع‌بلند؛ B16.11 برای زانویی فورج‌شده با دو سر SW یا دو سر رزوه‌ای. کلاس B16.11 کلید بُعدی است، نه کلاس PMS.', 'en' => 'B16.9 is the BW long-radius path; B16.11 is the forged path with two SW or two threaded ends. B16.11 class is a dimensional lookup key, not the project PMS class.'],
        'elbowQualifier' => ['fa' => 'گونه / زاویهٔ خم', 'en' => 'Variant / bend angle'],
        'elbowQualifierHelp' => ['fa' => 'B16.9: فقط 90LR یا 45LR. B16.11: فقط 90 یا 45 درجه؛ B16.11 عنوان LR/SR ندارد و با B16.9 alias نمی‌شود.', 'en' => 'B16.9: 90LR or 45LR only. B16.11: 90 or 45 degrees only; B16.11 does not name LR/SR elbows and is not aliased to B16.9.'],
        'elbowClass' => ['fa' => 'کلاس بُعدی B16.11', 'en' => 'B16.11 dimensional class'],
        'elbowClassHelp' => ['fa' => 'برای B16.11 اجباری و صریح؛ خالی برای B16.9. این مقدار از کلاس PMS یا pressure rating استنباط نمی‌شود.', 'en' => 'Required explicitly for B16.11; leave blank for B16.9. This is not inferred from PMS or treated as a direct pressure rating.'],
        'elbowEndType' => ['fa' => 'نوع سر هر دو انتها', 'en' => 'End type at both ends'],
        'elbowEndTypeHelp' => ['fa' => 'برای B16.11 صریح انتخاب کنید: SW یا SC. این پروفیل سرهای مختلط و street elbow را پوشش نمی‌دهد.', 'en' => 'Choose explicitly for B16.11: SW or SC. Mixed-end and street elbows are outside this profile.'],
        'elbowGeometryHelp' => ['fa' => 'این پروفیل هندسهٔ پورت است، نه مدل CAD. لنگر مرکز P1 است؛ +X از P1 به تقاطع مجازی امتداد محورهای مرکز پورت‌ها می‌رود؛ +Y سمت خم را تعیین می‌کند و رول صریحاً صفحهٔ خم را می‌چرخاند. مقدار center-to-end از ردیف B16.9-2018 Table 6.1-1 می‌آید؛ این فایل، تمپلت Autodesk Plant 3D نیست.', 'en' => 'This is a port-geometry profile, not a CAD solid. The anchor is P1 centre; local +X runs from P1 to the virtual intersection of the extended port centre-lines; +Y selects the bend side and explicit roll clocks the bend plane. Centre-to-end comes from B16.9-2018 Table 6.1-1; this is not an Autodesk Plant 3D template.'],
        'capGeometryHelp' => ['fa' => 'فقط مرکز/محور پورتِ سر باز pose می‌شود؛ مبدأ مرکز پورت، +X به‌سمت انتهای بسته و نرمال بیرونی پورت −X است. رول بر پورت اثر ندارد. برای NPS 1/2–24، طول مرجع محوری E/E1 و نقطهٔ مرجع سر بسته فقط با ضخامت مشخص‌شدهٔ قابل‌اعمال و منبع آن حل می‌شود؛ این خروجی کانتور سه‌بعدی، سطح بدنه یا تماس جوش نیست. schedule جانشین نمی‌شود و منبع واردشده راستی‌آزمایی نمی‌شود. NPS 26–48 تا ثبت توافق سازنده UNRESOLVED می‌ماند.', 'en' => 'Only the open-end port centre/axis is posed; the origin is the port centre, +X points toward the closed end and the port outward normal is −X. Roll does not affect the port. For NPS 1/2–24, only the axial E/E1 reference length and closed-end reference point resolve when applicable specified cap wall thickness and its source are entered; this is not a 3D contour, body surface, or weld-contact model. No schedule substitution is made and the entered source is not verified. NPS 26–48 remain UNRESOLVED pending manufacturer agreement.'],
        'capThickness' => ['fa' => 'ضخامت مشخص‌شدهٔ درپوش برای انتخاب E/E1 (mm)', 'en' => 'Specified cap wall thickness for E/E1 selection (mm)'],
        'capThicknessSource' => ['fa' => 'منبع ضخامت (سند/بند/ردیف)', 'en' => 'Thickness source (document/clause/row)'],
        'capThicknessSourceHelp' => ['fa' => 'ورودی صریح ثبت می‌شود؛ مرجع فقط مقدار B16.9 را انتخاب می‌کند و اعتبار منبع یا قابلیت اعمال آن را تأیید نمی‌کند. بدون هر دو مقدار، مرجع محوری UNRESOLVED می‌ماند.', 'en' => 'Inputs are recorded as supplied; lookup selects the B16.9 value but does not verify source authority or applicability. Without both inputs, the axial reference stays UNRESOLVED.'],
        'capLengthSelection' => ['fa' => 'نقطهٔ سر بسته', 'en' => 'Closed-end reference point'],
        'capBodyExtentResolved' => ['fa' => 'طول مرجع محوری/نقطهٔ انتهای بسته حل شد؛ کانتور و سطح بدنه مدل نشده است؛ منبع ضخامت تأیید مستقل نشده', 'en' => 'Axial reference length/end point resolved; no body contour or surface is modelled; thickness source is unverified'],

        'capBodyExtentUnresolved' => ['fa' => 'UNRESOLVED — مرجع محوری/نقطهٔ انتهای بسته', 'en' => 'UNRESOLVED — axial reference/closed-end point'],
        'forgedElbowGeometryHelp' => ['fa' => 'این پروفیل فقط مختصات دو پورت است، نه CAD solid. B16.11-2021 فقط زاویه‌های 45/90 و ردیف‌های NPS/class مرجع را حل می‌کند. threaded از A (۹۰°) یا C (۴۵°)، مرکز تا انتها، استفاده می‌کند. برای SW، قرارداد برنامه datum پورت را کف سوکت می‌گیرد و A مرکز تا کف سوکت را مستقیم مصرف می‌کند؛ J عمق حداقل سوکت جداگانه ثبت می‌شود. فاصلهٔ تقریبی پیشنهادی پیش از جوش 1.5 mm اعمال نمی‌شود. هیچ شعاع LR/SR، انتهای مختلط، street elbow یا CAD solid استنباط نمی‌شود.', 'en' => 'This profile resolves two port coordinates only, not a CAD solid. B16.11-2021 resolves only 45/90-degree rows present for the exact NPS/class. Threaded uses table A (90°) or C (45°), centre-to-end. For SW, the application contract sets the port datum at the socket bottom and uses A directly; minimum socket depth J is recorded separately. The approximate recommended 1.5 mm pre-weld gap is not applied. No LR/SR radius, mixed ends, street elbow, or CAD solid is inferred.'],
        'geometryPoints' => ['fa' => 'مختصات پورت‌ها در فریم مدل (mm)', 'en' => 'Port coordinates in model frame (mm)'],
        'geometryPoint' => ['fa' => 'نقطه', 'en' => 'point'],
        'geometryAxis' => ['fa' => 'محور خروجی', 'en' => 'outward axis'],
        'frameRequired' => ['fa' => 'ابتدا فریم مدل پروژه را ثبت کنید.', 'en' => 'Define the project model frame before recording a pose.'],
        'poseDraftOnly' => ['fa' => 'ویرایش جهت‌گیری فقط در وضعیت DRAFT مجاز است.', 'en' => 'Pose editing is available only while the line is DRAFT.'],
        'jointGeometry' => ['fa' => 'تشخیص هندسی جوینت', 'en' => 'Joint geometry diagnostic'],
        'snapshotAction' => ['fa' => 'ثبت snapshot هندسهٔ جوینت‌ها', 'en' => 'Capture joint-geometry snapshots'],
        'snapshotHelp' => ['fa' => 'Snapshotها تغییرناپذیر و نسخه‌محورند؛ با تغییر هر ورودی STALE می‌شوند. ثبت نتیجه قاعدهٔ پذیرش نمی‌سازد؛ PASS/FAIL فقط وقتی تلرانسِ هر خانواده تعریف شده باشد صادر می‌شود.', 'en' => 'Snapshots are immutable and versioned; any changed input makes them STALE. Capture does not invent an acceptance rule; PASS/FAIL appears only where a per-family pose tolerance rule is defined.'],
        'snapshotMissing' => ['fa' => 'هنوز snapshot ثبت نشده؛ مقدار زیر محاسبهٔ زنده و ذخیره‌نشده است.', 'en' => 'No snapshot yet; the value below is live and not persisted.'],
        'snapshotCurrent' => ['fa' => 'snapshot جاری، بازنگری', 'en' => 'Current snapshot revision'],
        'snapshotStale' => ['fa' => 'STALE — ورودی‌ها از زمان snapshot تغییر کرده‌اند؛ برای ثبت نتیجهٔ تازه snapshot بگیرید.', 'en' => 'STALE — inputs changed since capture; capture a new snapshot to record a current result.'],
        'gap' => ['fa' => 'فاصلهٔ خام', 'en' => 'raw gap'],
        'axisDeviation' => ['fa' => 'انحراف محور از جهت مخالف', 'en' => 'outward-axis deviation from opposition'],
        'unassessed' => ['fa' => 'UNASSESSED', 'en' => 'UNASSESSED'],
        'unassessedHelp' => ['fa' => 'مقدار خام هندسی است؛ قاعده/تلرانس پذیرش برای PASS/FAIL تعریف نشده است.', 'en' => 'Raw geometry only; no acceptance rule/tolerance is defined for PASS/FAIL.'],
        'checkStale' => ['fa' => 'STALE — هندسهٔ وابسته تا ثبت pose تازه قابل ارزیابی نیست.', 'en' => 'STALE — dependent geometry cannot be evaluated until a new pose is recorded.'],
        'checkUnresolved' => ['fa' => 'UNRESOLVED — دادهٔ هندسی کافی برای این جوینت وجود ندارد.', 'en' => 'UNRESOLVED — insufficient geometry is available for this joint.'],
        'branchBetaTitle' => ['fa' => 'β مستخرج از pose — فقط تشخیصی؛ β صریح جوینت مرجع می‌ماند', 'en' => 'Pose-derived branch β (diagnostic only; explicit joint β remains authoritative)'],
        'geometryBeta' => ['fa' => 'β از هندسه', 'en' => 'Geometry β'],
        'recordedBeta' => ['fa' => 'β ثبت‌شده', 'en' => 'Recorded β'],
        'betaDelta' => ['fa' => 'Δ خام (هندسه − ثبت‌شده)', 'en' => 'Raw Δ (geometry − recorded)'],
        'betaDiagnosticHelp' => ['fa' => 'مقدار خام است؛ قاعدهٔ پذیرش یا تلرانس اختلاف تعیین نشده. این تشخیص β صریح را تغییر نمی‌دهد و وارد θ یا PAD نمی‌شود.', 'en' => 'Raw values only; no acceptance rule or mismatch tolerance is defined. This diagnostic does not change explicit β and does not feed θ or PAD.'],
        'betaDiagnosticUnresolved' => ['fa' => 'UNRESOLVED — pose جاری و محور هر دو PIPE برای محاسبهٔ β در دسترس نیستند.', 'en' => 'UNRESOLVED — current poses and both PIPE axes are required for geometry β.'],
        'betaDiagnosticStale' => ['fa' => 'STALE — فریم/واحد یا poseها برای مقایسه سازگار نیستند.', 'en' => 'STALE — frames, units, or poses are not compatible for comparison.'],
        'branchStationTitle' => ['fa' => 'پروجکشن ایستگاه انشعاب از pose — تشخیصی؛ سر بالادست مشخص نشده', 'en' => 'Pose-derived branch station projection (diagnostic only; upstream end is not identified)'],
        'stationRecorded' => ['fa' => 'ایستگاه ثبت‌شده', 'en' => 'Recorded station'],
        'headerPoseLength' => ['fa' => 'طول محور هدر از pose', 'en' => 'Header axis length from pose'],
        'perpendicularAxisDistance' => ['fa' => 'فاصلهٔ عمود نقطهٔ پورت شاخه تا محور هدر', 'en' => 'Branch-port point perpendicular distance to header axis'],
        'recordedStationWithinPoseLength' => ['fa' => 'ایستگاه ثبت‌شده در بازهٔ طول هدرِ poseشده است', 'en' => 'Recorded station is within pose-derived header length'],
        'recordedStationOverrun' => ['fa' => 'بیرون‌زدگی ایستگاه ثبت‌شده از طول هدر', 'en' => 'Recorded station overrun beyond pose-derived header length'],
        'projectionWithinSpan' => ['fa' => 'تصویر محوری بین دو سر هدر است', 'en' => 'Axial projection lies between header endpoints'],
        'projectionOverrunPort1' => ['fa' => 'بیرون‌زدگی محوری از سمت پورت ۱', 'en' => 'Axial overrun beyond port 1'],
        'projectionOverrunPort2' => ['fa' => 'بیرون‌زدگی محوری از سمت پورت ۲', 'en' => 'Axial overrun beyond port 2'],
        'hostSurfaceTitle' => ['fa' => 'باقی‌ماندهٔ شعاعی تا استوانهٔ بیرونی PIPE هدر — تماس‌سنجی نیست', 'en' => 'Radial residual to host PIPE outer cylinder — not a contact assessment'],
        'hostPipeOd' => ['fa' => 'OD مرجع PIPE هدر', 'en' => 'Reference host PIPE OD'],
        'hostOdProvenance' => ['fa' => 'منبع OD', 'en' => 'OD size reference'],
        'referenceVersion' => ['fa' => 'نسخه', 'en' => 'version'],
        'referenceSource' => ['fa' => 'مبنای مرجع', 'en' => 'source'],
        'rootPointRadialDistance' => ['fa' => 'فاصلهٔ شعاعی نقطهٔ ریشه تا محور', 'en' => 'Root-port point radial distance to axis'],
        'rootSurfaceResidual' => ['fa' => 'باقی‌ماندهٔ شعاعی نقطه تا شعاع بیرونی', 'en' => 'Point radial residual to outer radius'],
        'hostSurfaceHelp' => ['fa' => 'قطر خارجی از مرجع NPS pipe-sizes و فاصله از محور poseشده محاسبه شده است؛ علامت مثبت بیرون و منفی داخل شعاع را نشان می‌دهد. این فاصلهٔ نقطهٔ مرکز پورت است، نه سطح لولهٔ شاخه یا تماس جوش؛ تلرانس/قاعده پذیرش ندارد، زاویهٔ محیطی/θ نمی‌سازد و تماس دیواره UNRESOLVED می‌ماند.', 'en' => 'OD comes from the NPS pipe-sizes reference and distance from the posed axis. Positive is outside and negative is inside the host radius. This measures the branch root-port centre point, not branch-pipe surface or weld contact; no acceptance tolerance/rule or circumferential angle/θ is inferred, and wall contact remains UNRESOLVED.'],
        'yes' => ['fa' => 'بله', 'en' => 'Yes'],
        'no' => ['fa' => 'خیر', 'en' => 'No'],
        'stationFromPort1' => ['fa' => 'ایستگاه تصویرشده از پورت ۱', 'en' => 'Station projected from port 1'],
        'stationFromPort2' => ['fa' => 'ایستگاه تصویرشده از پورت ۲', 'en' => 'Station projected from port 2'],
        'stationDeltaFromPort1' => ['fa' => 'Δ خام ایستگاه از پورت ۱ (هندسه − ثبت‌شده)', 'en' => 'Raw station Δ from port 1 (geometry − recorded)'],
        'stationDeltaFromPort2' => ['fa' => 'Δ خام ایستگاه از پورت ۲ (هندسه − ثبت‌شده)', 'en' => 'Raw station Δ from port 2 (geometry − recorded)'],
        'stationDiagnosticHelp' => ['fa' => 'همهٔ مقادیر روابط هندسی خام از pose هستند: ایستگاه از هر دو سر، فاصلهٔ عمود تا محور نامتناهی، بیرون‌زدگی تصویر محوری از بازهٔ بین دو پورت، و مقایسهٔ ایستگاه ثبت‌شده با طول poseشدهٔ هدر. هیچ تلرانس/قاعدهٔ پذیرش اعمال نشده؛ این‌ها شعاع، سطح یا تماس هدر را تعیین نمی‌کنند، branch_offset_mm مصرف نمی‌شود، تشخیص UNASSESSED و تماس دیواره UNRESOLVED می‌ماند.', 'en' => 'All values are raw pose geometry: stations from both endpoint origins, perpendicular distance to the infinite axis, projected overrun beyond the port-to-port span, and the recorded station compared with pose-derived header length. No tolerance or acceptance rule is applied; these values do not define header radius, surface, or contact, branch_offset_mm is not used, the check remains UNASSESSED, and wall contact remains UNRESOLVED.'],
        'stationDiagnosticUnresolved' => ['fa' => 'UNRESOLVED — pose دو PIPE و نقاط دو سر هدر برای پروجکشن ایستگاه در دسترس نیستند.', 'en' => 'UNRESOLVED — both PIPE poses and the header endpoint points are required for station projection.'],
        'stationDiagnosticStale' => ['fa' => 'STALE — فریم/واحد یا poseها برای پروجکشن ایستگاه سازگار نیستند.', 'en' => 'STALE — frames, units, or poses are not compatible for station projection.'],
        'seq'      => ['fa' => 'ردیف', 'en' => 'No.'],
        'type'     => ['fa' => 'نوع', 'en' => 'Type'],
        'size'     => ['fa' => 'سایز', 'en' => 'Size'],
        'ports'    => ['fa' => 'پورت‌ها', 'en' => 'Ports'],
        'length'   => ['fa' => 'طول', 'en' => 'Length'],
        'actions'  => ['fa' => 'اقدام', 'en' => 'Actions'],
        'remove'   => ['fa' => 'حذف', 'en' => 'Remove'],
        'none'     => ['fa' => 'هنوز چیزی روی این خط مدل نشده است. اولین قطعه را اضافه کنید.',
                       'en' => 'Nothing modelled on this line yet. Add the first component.'],
        'openends' => ['fa' => 'سرهای باز', 'en' => 'Open ends'],
        'complete' => ['fa' => 'سر بازی نمانده — این خط از نظر ساختاری کامل است.',
                       'en' => 'No open ends — this line is structurally complete.'],
        'attach'   => ['fa' => 'اتصال قطعه به این سر', 'en' => 'Attach a component to this end'],
        'attachbtn'=> ['fa' => 'اتصال', 'en' => 'Attach'],
        'lineowner'=> ['fa' => 'خط مالک رجیستر و مرجع PMS', 'en' => 'Joint register and PMS owner line'],
        'ownerBranch' => ['fa' => 'خط شاخه', 'en' => 'Branch line'],
        'ownerHeader' => ['fa' => 'خط هدر', 'en' => 'Header line'],
        'branchroot'=> ['fa' => 'ریشهٔ انشعاب', 'en' => 'Branch root'],
        'ownerHeaderLine' => ['fa' => 'خط هدرِ مرجع رجیستر/PMS برای جوینت پورت BRANCH سه‌راهی/چهارراهی', 'en' => 'Header line as register/PMS owner for TEE/CROSS branch-port weld'],
        'ownerHelp'=> ['fa' => 'برای جوینت‌های دیگرِ روی شاخه، ریشهٔ دیواره‌ای P2P/OLET را انتخاب کنید تا مالکیت HEADER به خط هدر ریشه متصل شود. قوانین PMS از کلاس خط مالک انتخاب‌شده گرفته می‌شوند: BRANCH یعنی کلاس خط شاخه و HEADER یعنی کلاس خط هدر.', 'en' => 'For other joints along a branch, select its P2P/OLET wall root to use the root header as owner. PMS rules come from the selected owner line: BRANCH uses the branch-line class; HEADER uses the header-line class.'],
        'ownerTeeCrossHelp' => ['fa' => 'برای جوینت پورت BRANCH سه‌راهی/چهارراهی، در حالت HEADER خط هدر را مستقیم انتخاب کنید؛ قوانین PMS از کلاس همان خط گرفته می‌شوند. در صورت انتخاب ریشهٔ P2P/OLET، خط انتخابی باید با هدر ریشه یکی باشد؛ با مالکیت BRANCH این فیلد را خالی بگذارید. پورت‌ها و اجزای فیزیکی جابه‌جا نمی‌شوند.', 'en' => 'For a TEE/CROSS BRANCH-port weld, select the header line when HEADER owns it; PMS rules then come from that line’s class. If you also select a P2P/OLET root, the selected line must match its header; leave this field blank when BRANCH owns the joint. Physical ports and components are not moved.'],
        'ownerScopeHelp' => ['fa' => 'انتخاب مالک دستی، هم رجیستر/شماره‌گذاری و هم کلاس PMS مرجع جوینت را تعیین می‌کند؛ هیچ مرزی در فلنج یا شیر حدس زده نمی‌شود.', 'en' => 'The manually selected owner determines both the register/number and governing PMS class; no boundary is inferred at a flange or valve.'],
        'jointPhysicalLine' => ['fa' => 'خط فیزیکی شاخه', 'en' => 'Physical branch line'],
        'wallFormTitle' => ['fa' => 'ایجاد جوینت انشعاب روی دیوارهٔ هدر', 'en' => 'Create a branch-to-header-wall joint'],
        'wallKind' => ['fa' => 'نوع اتصال دیواره‌ای', 'en' => 'Wall connection type'],
        'wallP2p' => ['fa' => 'انشعاب P2P', 'en' => 'P2P branch'],
        'wallOlet' => ['fa' => 'OLET', 'en' => 'OLET fitting'],
        'wallBranchPort' => ['fa' => 'سر باز لولهٔ انشعاب', 'en' => 'Open branch-pipe end'],
        'wallOletComponent' => ['fa' => 'قطعهٔ OLET روی خط انشعاب', 'en' => 'OLET component on this branch line'],
        'wallHeader' => ['fa' => 'لولهٔ هدر', 'en' => 'Header pipe'],
        'wallBranchKind' => ['fa' => 'روش اتصال P2P', 'en' => 'P2P branch form'],
        'wallStubIn' => ['fa' => 'استاب‌این', 'en' => 'Stub-in'],
        'wallStubOn' => ['fa' => 'استاب‌آن', 'en' => 'Stub-on'],
        'wallStation' => ['fa' => 'ایستگاه روی هدر (میلی‌متر)', 'en' => 'Station along header (mm)'],
        'wallOffset' => ['fa' => 'آفست از محور هدر (میلی‌متر)', 'en' => 'Offset from header centreline (mm)'],
        'wallBeta' => ['fa' => 'زاویهٔ β بین محور شاخه و هدر (درجه)', 'en' => 'β between branch and header axes (degrees)'],
        'wallBetaHelp' => ['fa' => 'برای P2P الزامی است؛ ۹۰° یعنی عمود. دامنهٔ ثبت ۴۵° تا ۹۰° است. برای OLET خالی بماند. β، θ یا چرخش component نیست.', 'en' => 'Required for P2P; 90° means perpendicular. Record 45°–90°. Leave blank for OLET. β does not encode θ or component rotation.'],
        'wallCreate' => ['fa' => 'ثبت جوینت دیواره‌ای', 'en' => 'Create wall joint'],
        'wallSelect' => ['fa' => '— انتخاب کنید —', 'en' => '— Select —'],
        'wallNoCandidates' => ['fa' => 'ابتدا یک سر باز لولهٔ انشعاب یا OLET با پورت RUN باز روی این خط مدل کنید.', 'en' => 'Place an open branch-pipe end or an OLET with an open RUN port on this line first.'],
        'wallNoHeader' => ['fa' => 'ابتدا لولهٔ هدر با سایز و طول مشخص مدل کنید.', 'en' => 'Place a header pipe with a known size and length first.'],
        'padTitle' => ['fa' => 'پد تقویتی P2P', 'en' => 'P2P reinforcement pad'],
        'padHelp' => ['fa' => 'فقط برای ریشهٔ مستقیم P2P (استاب‌این/استاب‌آن): ضخامت از PMS صادرشدهٔ خط هدر خوانده می‌شود و نصب، قطعهٔ فیزیکی را همراه دو جوش فیلتِ شماره‌دار جداگانه روی رجیستر هدر می‌سازد. جنس PAD اگر در value.pad_material قاعدهٔ PMS نیاید، از PIPE_MATERIAL هدر گرفته می‌شود؛ جنس تصریح‌شده در همان قاعده اعمال می‌شود. β باید صریحاً روی ریشه ثبت شده باشد؛ روش فعلی پروفیل زینی فقط برای β=۹۰° و آفست صفر معتبر است.', 'en' => 'Direct P2P stub-in/stub-on roots only: thickness comes from the header line’s issued PMS, and installation creates one physical pad plus two separately numbered fillet joints on the header register. If value.pad_material is absent from the PMS branch rule, PAD uses the header PIPE_MATERIAL; an explicitly declared PAD material is honored. β must be explicitly recorded on the root; the current saddle-perimeter method supports only β=90° and zero offset.'],
        'padMajorAxis' => ['fa' => 'محور بزرگ، روی محیط هدر', 'en' => 'Major axis, around header'],
        'padMinorAxis' => ['fa' => 'محور کوچک، در امتداد هدر', 'en' => 'Minor axis, along header'],
        'padMajorAxisShort' => ['fa' => 'محور بزرگ', 'en' => 'Major axis'],
        'padMinorAxisShort' => ['fa' => 'محور کوچک', 'en' => 'Minor axis'],
        'padZoneHalfWidth' => ['fa' => 'نیم‌عرض ناحیهٔ تقویت d₂', 'en' => 'Reinforcement-zone half-width d₂'],
        'padBeta' => ['fa' => 'زاویهٔ β', 'en' => 'Branch angle β'],
        'padGeometryNote' => ['fa' => 'این ابعاد کران‌های مرز بیرونیِ اسمی‌اند، نه حداقل کد یا نقشهٔ ساخت. منحنی تماس ایده‌آل دو استوانه و امتداد یکنواخت روی سطح بازشدهٔ هدر جداگانه ثبت می‌شوند؛ ضخامت دیواره، θ/چرخش، لقی Fit-up و تلرانس ساخت در پروفیل برش منظور نشده‌اند.', 'en' => 'These are bounds of the nominal outer perimeter—not code minimums or a fabrication drawing. The ideal cylinder-contact curve and uniform offset on the developed header surface are recorded separately; wall compensation, θ/rotation, fit-up clearance, and fabrication tolerance are not included in a cut profile.'],
        'pad3dTitle' => ['fa' => 'نمای سه‌بعدی شماتیک و ابعاد محاسبه‌شده', 'en' => '3D schematic and calculated dimensions'],
        'pad3dNote' => ['fa' => 'این نمایش، مرز بیرونی نمونه‌برداری‌شده را روی سطح هدر می‌پیچد؛ منحنی تماس استوانه‌ای و امتداد یکنواخت روی سطح بازشده جداگانه محاسبه و ذخیره می‌شوند. برش ضخامت‌دار شاخه، جبران دیواره، پخ/آماده‌سازی جوش، Fit-up و تلرانس ساخت مدل نشده‌اند؛ نقشهٔ ساخت نیست. فقط β=۹۰° و آفست صفر.', 'en' => 'This schematic wraps the sampled outer perimeter onto the header; the cylinder-contact curve and uniform developed-surface offset are calculated and stored separately. It does not model the branch wall cut, wall compensation, weld preparation, fit-up, or fabrication tolerances, and is not a fabrication drawing. Only β=90° and zero offset are supported.'],
        'pad3dControls' => ['fa' => 'برای چرخاندن نما بکشید؛ این فقط دوربین است و θ/چرخش قطعه نیست. با چرخ ماوس بزرگ‌نمایی کنید.', 'en' => 'Drag to rotate the camera only—not θ or part rotation. Use the mouse wheel to zoom.'],
        'pad3dReset' => ['fa' => 'بازنشانی نما', 'en' => 'Reset view'],
        'pad3dRotateLeft' => ['fa' => 'چرخش به چپ', 'en' => 'Rotate left'],
        'pad3dRotateRight' => ['fa' => 'چرخش به راست', 'en' => 'Rotate right'],
        'pad3dCanvasFallback' => ['fa' => 'نمای سه‌بعدی شماتیک PAD؛ ابعاد در کنار شکل درج شده‌اند.', 'en' => '3D PAD schematic; calculated dimensions are listed beside the view.'],
        'pad3dRenderError' => ['fa' => 'نمای سه‌بعدی برای این snapshot قابل نمایش نیست؛ مقادیر ذخیره‌شده همچنان مرجع هستند.', 'en' => 'The 3D view is unavailable for this snapshot; the saved dimensions remain authoritative.'],
        'pad3dSpanError' => ['fa' => 'پوش محاسبه‌شده تقریباً از یک دور کامل هدر بزرگ‌تر است؛ برای جلوگیری از نمایش گمراه‌کننده، مدل سه‌بعدی رسم نشد.', 'en' => 'The calculated envelope is approximately larger than one full header circumference, so the 3D schematic was withheld to avoid a misleading wrap.'],
        'pad3dHeaderOD' => ['fa' => 'قطر بیرونی هدر', 'en' => 'Header OD'],
        'pad3dBranchOD' => ['fa' => 'قطر بیرونی شاخه', 'en' => 'Branch OD'],
        'pad3dSchedule' => ['fa' => 'Schedule', 'en' => 'Schedule'],
        'pad3dCa' => ['fa' => 'CA حاکم', 'en' => 'Governing CA'],
        'pad3dOffset' => ['fa' => 'آفست', 'en' => 'Offset'],
        'padDirectionAround' => ['fa' => 'در راستای محیط هدر', 'en' => 'around header'],
        'padDirectionAlong' => ['fa' => 'در امتداد هدر', 'en' => 'along header'],
        'padRoot' => ['fa' => 'ریشهٔ P2P', 'en' => 'P2P wall root'],
        'padInstall' => ['fa' => 'نصب پد و دو جوش فیلت', 'en' => 'Install pad and two fillets'],
        'padNone' => ['fa' => 'ریشهٔ مستقیم P2P بدون پد که PMS صادرشدهٔ خط هدر برای آن نصب پد را الزامی کند موجود نیست.', 'en' => 'No uncovered direct P2P root currently requires a pad under its header’s issued PMS rule.'],
        'padList' => ['fa' => 'پدهای تقویتی نصب‌شده', 'en' => 'Installed reinforcement pads'],
        'padThickness' => ['fa' => 'ضخامت پد', 'en' => 'Pad thickness'],
        'padMaterial' => ['fa' => 'جنس PAD', 'en' => 'PAD material'],
        'padMaterialDefault' => ['fa' => 'پیش‌فرض از جنس هدر', 'en' => 'defaulted from header'],
        'padMaterialPms' => ['fa' => 'طبق قاعدهٔ PMS', 'en' => 'as declared in PMS'],
        'padStressRatio' => ['fa' => 'نسبت تنش PAD به هدر', 'en' => 'PAD/run stress ratio'],
        'padHeaderJoint' => ['fa' => 'جوش پد به هدر', 'en' => 'Pad-to-header fillet'],
        'padBranchJoint' => ['fa' => 'جوش پد به لولهٔ شاخه', 'en' => 'Pad-to-branch-pipe fillet'],
        'padWeldRequirements' => ['fa' => 'حداقل‌های دو جوش فیلت PAD', 'en' => 'PAD fillet-weld minimums'],
        'padWeldThroat' => ['fa' => 'حداقل گلویی طراحی', 'en' => 'Minimum design throat'],
        'padWeldEqualLeg' => ['fa' => 'معادل نظری اندازهٔ پای مساوی', 'en' => 'Theoretical equal-leg equivalent'],
        'padWeldBasis' => ['fa' => 'این مقادیر حداقل گلویی طراحی طبق B31.3-2024 هستند؛ معادل پای مساوی فقط نظری است. اندازهٔ واقعی جوش و پذیرش بازرسی در اینجا ثبت یا تأیید نمی‌شود.', 'en' => 'These are B31.3-2024 minimum design throats; equal-leg values are theoretical equivalents. Actual as-welded size and inspection acceptance are not recorded or verified here.'],
        'padOwner' => ['fa' => 'مالک رجیستر/PMS', 'en' => 'Register/PMS owner'],
        'padWeldMetrics' => ['fa' => 'جوش فیلت پد، شماره‌گذاری‌شده روی این خط', 'en' => 'Pad fillet welds registered on this line'],
        'padPhysicalElsewhere' => ['fa' => 'جوش فیلت پدِ فیزیکی این خط که در خط دیگری شماره‌گذاری شده', 'en' => 'Pad fillets physically on this line but registered elsewhere'],
        'padSideHeader' => ['fa' => 'سمت هدر', 'en' => 'header side'],
        'padSideBranch' => ['fa' => 'سمت شاخه', 'en' => 'branch side'],
        'padFilletTo' => ['fa' => 'فیلت به', 'en' => 'fillet to'],
        'padRuleRequired' => ['fa' => 'نصب پد فقط وقتی مجاز است که قاعدهٔ صادرشدهٔ PMS هدر برای این سایز، پد را الزام کند.', 'en' => 'A pad can be installed only when the header’s issued PMS rule requires one for this size pair.'],
        'add'      => ['fa' => 'افزودن قطعهٔ مستقل', 'en' => 'Add a standalone component'],
        'addbtn'   => ['fa' => 'افزودن', 'en' => 'Add'],
        'branch'   => ['fa' => 'سایز انشعاب', 'en' => 'Branch size'],
        'small'    => ['fa' => 'سر کوچک', 'en' => 'Small end'],
        'lenmm'    => ['fa' => 'طول (میلی‌متر)', 'en' => 'Length (mm)'],
        'lengthGeometryHelp' => ['fa' => 'فقط برای پروفیل هندسی: طول PIPE همان طول برش ثبت‌شده است؛ طول NIPPLE فاصلهٔ انتها تا انتها میان صفحه‌های مرکزی پورت است. این فیلد برای ELBOW به‌کار نمی‌رود؛ center-to-end فقط از مرجع B16.9 و qualifier صریح خوانده می‌شود.', 'en' => 'For geometry profiles only: PIPE length is its entered cut length; NIPPLE length is end-to-end between port centre planes. This field does not define an ELBOW; centre-to-end is read from the B16.9 reference row selected by its explicit qualifier.'],
        'sched'    => ['fa' => 'رده', 'en' => 'Schedule'],
        'issuedPms'=> ['fa' => 'بازنگری PMS زمان صدور', 'en' => 'Issued PMS revision'],
        'unmapped' => ['fa' => 'در انتظار بررسی کلاس و بازنگری PMS', 'en' => 'Class/PMS revision review required'],
        'scheduleMatches' => ['fa' => 'منطبق با ردهٔ PMS زمان صدور', 'en' => 'Matches issued PMS schedule'],
        'scheduleDiffers' => ['fa' => 'مغایر با ردهٔ PMS زمان صدور', 'en' => 'Differs from issued PMS schedule'],
        'scheduleUnknown' => ['fa' => 'ردهٔ PMS قابل بررسی نیست', 'en' => 'Issued PMS schedule cannot be checked'],
        'expected' => ['fa' => 'ردهٔ مورد انتظار', 'en' => 'Expected'],
        'requestReview' => ['fa' => 'درخواست بررسی مغایرت', 'en' => 'Request discrepancy review'],
        'requestReason' => ['fa' => 'دلیل و شرح مغایرت (تأیید نیست)', 'en' => 'Reason for discrepancy (not approval)'],
        'reviewPending' => ['fa' => 'درخواست بررسی ثبت شده؛ هنوز تأیید نشده است', 'en' => 'Review requested; not approved'],
        'taperProposal' => ['fa' => 'Taper داخلیِ پیشنهادی (صرفاً طرح؛ تأیید Fit-up نیست)', 'en' => 'Proposed internal taper (plan only; not Fit-up acceptance)'],
        'remedyUndetermined' => ['fa' => 'روش رفع هنوز تعیین نشده است', 'en' => 'Remedy not yet determined'],
        'requestHistory' => ['fa' => 'سابقهٔ درخواست‌های مغایرت', 'en' => 'Discrepancy request history'],
        'previousValue' => ['fa' => 'مقدار پیشین؛ برای ردهٔ فعلی معتبر نیست', 'en' => 'Previous value; not applicable to current schedule'],
        'unverifiedPmsClaim' => ['fa' => 'مقدار PMS این درخواست با مدرک حاکم فعلی قابل تطبیق نیست؛ مبنای پیش‌نویس جدید نیست', 'en' => 'Request PMS value does not match the current issued basis; not eligible for a new draft'],
        'reviewRecorded' => ['fa' => 'رویداد بررسی ثبت شده؛ تأیید مهندسی احراز نشده', 'en' => 'Review event recorded; engineering acceptance not established'],
        'internalDraft' => ['fa' => 'پیش‌نویس داخلی؛ صادر نشده', 'en' => 'Internal draft; not issued'],
        'externalMetadata' => ['fa' => 'اطلاعات گزارش بیرونی؛ راستی‌آزمایی نشده', 'en' => 'External report metadata; not verified'],
        'captureDraft' => ['fa' => 'ساخت پیش‌نویس داخلی TQ/NCR (بدون صدور)', 'en' => 'Create internal TQ/NCR draft (not issued)'],
        'captureExternal' => ['fa' => 'ثبت اطلاعات TQ/NCR صادرشده در خارج (بدون تأیید)', 'en' => 'Record externally issued TQ/NCR metadata (not verified)'],
        'reportNumber' => ['fa' => 'شمارهٔ گزارش بیرونی', 'en' => 'External report number'],
        'reportRevision' => ['fa' => 'بازنگری (اختیاری)', 'en' => 'Revision (optional)'],
        'reportIssuer' => ['fa' => 'صادرکنندهٔ بیرونی', 'en' => 'External issuer'],
        'reportSigner' => ['fa' => 'نام امضاکنندهٔ بیرونی', 'en' => 'External signatory'],
        'reportCapacity' => ['fa' => 'سمت امضاکننده', 'en' => 'Signatory capacity'],
        'reportIssuedAt' => ['fa' => 'تاریخ صدور بیرونی', 'en' => 'External issue date'],
        'reportSignedAt' => ['fa' => 'تاریخ امضا', 'en' => 'Signature date'],
        'reportRegister' => ['fa' => 'مرجع رجیستر/بایگانی بیرونی', 'en' => 'External register reference'],
        'reportDetails' => ['fa' => 'جزئیات اطلاعات ثبت‌شده (ادعای بیرونی؛ راستی‌آزمایی نشده)', 'en' => 'Recorded details (external claim; not verified)'],
        'reportRecordedAt' => ['fa' => 'زمان ثبت در سامانه', 'en' => 'Recorded in system at'],
        'reportRecorder' => ['fa' => 'شناسهٔ ثبت‌کننده در سامانه (نه صادرکننده)', 'en' => 'System recorder ID (not issuer)'],
        'inherit'  => ['fa' => 'سایز از پورت والد به ارث می‌رسد و قابل تایپ نیست.',
                       'en' => 'The size is inherited from the parent port and cannot be typed.'],
        'locked'   => ['fa' => 'این خط ابلاغ شده است؛ تغییر مدل آن نیاز به بازگشت به پیش‌نویس دارد.',
                       'en' => 'This line is released; changing its model needs a revert to draft first.'],
        'portsnote'=> ['fa' => 'تعداد پورت‌ها از نوع قطعه می‌آید — سه‌راه همیشه سه پورت دارد و کسی آن را وارد نمی‌کند.',
                       'en' => 'The port count comes from the component type — a tee always has three, and nobody types that.'],
        'joints'   => ['fa' => 'اتصالات', 'en' => 'Joints'],
        'jnone'    => ['fa' => 'هنوز اتصالی روی این خط ثبت نشده است.', 'en' => 'No joints on this line yet.'],
        'jnum'     => ['fa' => 'شماره', 'en' => 'No.'],
        'jtype'    => ['fa' => 'نوع', 'en' => 'Type'],
        'jbetween' => ['fa' => 'بین', 'en' => 'Between'],
        'wall'     => ['fa' => 'دیواره', 'en' => 'wall'],
        'station'  => ['fa' => 'ایستگاه', 'en' => 'station'],
        'jstate'   => ['fa' => 'وضعیت', 'en' => 'State'],
        'jdia'     => ['fa' => 'قطر-اینچ', 'en' => 'Dia-inch'],
        'junnum'   => ['fa' => 'بدون شماره', 'en' => 'not numbered'],
        'jwelds'   => ['fa' => 'جوش', 'en' => 'welds'],
        'jfitted'  => ['fa' => 'مونتاژشده', 'en' => 'fitted'],
        'jdianote' => ['fa' => 'قطر-اینچ همیشه از سر کوچک‌تر گرفته می‌شود؛ ذخیره نمی‌شود و هر بار محاسبه می‌گردد.',
                       'en' => 'Dia-inch always takes the smaller end; it is computed, never stored.'],
    ];
    $L = fn (string $k): string => $t[$k][$lang] ?? $t[$k]['en'];
    $num = fn ($v): string => \App\Support\JalaliDate::digits((string) $v, $lang);
    $formatMm = fn ($value): string => $num(rtrim(rtrim(number_format((float) $value, 3, '.', ''), '0'), '.'));

    // Inch marks inside an <option>: no markup is allowed there, so <bdi> is
    // out. A trailing LRM pins the quote to its number rather than letting
    // the bidi algorithm float it to the visual start of the line.
    $inch = fn ($v): string => \App\Support\JalaliDate::digits((string) $v, $lang).'"'.($lang === 'fa' ? "\u{200E}" : '');

    $tplName = function (string $code) use ($templates, $lang): string {
        foreach ($templates as $tpl) {
            if ($tpl['code'] === $code) {
                return $tpl['name'][$lang] ?? $tpl['name']['en'] ?? $code;
            }
        }
        return $code;
    };

    $q = ['lang' => $lang] + (request()->has('sid') ? ['sid' => request()->query('sid')] : []);
    $base = "/projects/{$project->code}/piping/{$line->id}/model?".http_build_query($q);
@endphp
<!doctype html>
<html lang="{{ $lang }}" dir="{{ $dir }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $line->line_number }} — {{ $L('title') }}</title>
@include('partials.shell')
@include('partials.tabletools')
<script src="{{ asset('js/branch-pad-3d.js') }}" defer></script>
</head>
<body>
<div class="app">
@include('partials.sidebar')
<div class="wrap">
@include('partials.topbar')

  <h1>{{ $L('title') }}</h1>
  <div class="sub">
    <span class="mono">{{ $line->line_number }}</span>
    · {{ $line->subsystem?->code }}
    @if($line->nominal_size) · <bdi>{{ $num($line->nominal_size) }}"</bdi> @endif
    @if($line->pipingClass) · {{ $line->pipingClass->code }} @endif
  </div>
  @if($line->pms_class_snapshot_id !== null)
    @php $issued = $line->pmsSnapshot?->documentRevision; @endphp
    <div style="font-size:12px;color:var(--muted);margin-top:5px;">
      {{ $L('issuedPms') }}:
      {{ $issued?->document?->number ?? 'PMS' }} · {{ $issued?->revision ?? '—' }}
      @if($issued?->suitability) ({{ $issued->suitability }}) @endif
    </div>
  @else
    <div style="font-size:12px;color:#fca5a5;margin-top:5px;">{{ $L('unmapped') }}</div>
  @endif
  <p style="color:var(--muted);font-size:13px;line-height:1.8;margin:6px 0 0;">{{ $L('sub') }}</p>
  <p style="margin:10px 0 0;">
    <a href="/projects/{{ $project->code }}/piping?{{ http_build_query($q) }}"
       style="color:var(--accent,#60a5fa);font-size:13px;">&larr; {{ $L('back') }}</a>
    <span style="color:var(--line);margin:0 8px">|</span>
    <a href="/projects/{{ $project->code }}/plant3d?{{ http_build_query($q) }}"
       style="color:var(--accent,#60a5fa);font-size:13px;">{{ $fa ? 'کاتالوگ Plant 3D' : 'Plant 3D catalog' }} &rarr;</a>
  </p>

  @if(! $editable)
    <div style="margin-top:14px;padding:10px 12px;border-radius:8px;border:1px solid #92400e;background:rgba(120,53,15,.25);color:#fcd34d;font-size:13px;line-height:1.7;">
      {{ $L('locked') }}
    </div>
  @endif

  @if(session('status'))
    <div role="status" style="margin-top:14px;padding:10px 12px;border-radius:8px;border:1px solid #14532d;background:rgba(20,83,45,.25);color:#86efac;font-size:13px;line-height:1.7;">
      {{ session('status') }}
    </div>
  @endif
  @if($errors->any())
    <div role="alert" style="margin-top:14px;padding:10px 12px;border-radius:8px;border:1px solid #7f1d1d;background:rgba(127,29,29,.25);color:#fca5a5;font-size:13px;line-height:1.7;">
      @foreach($errors->all() as $message)<div>{{ $message }}</div>@endforeach
    </div>
  @endif

  @include('piping.partials.model-frame')

  {{-- ------------------------------------------------ open ends --------- --}}
  <h2 style="margin-top:26px;font-size:16px;">{{ $L('openends') }}
    <span style="color:var(--muted);font-weight:400;font-size:13px;">({{ $num(count($open)) }})</span>
  </h2>

  @if(count($open) === 0)
    <div style="margin-top:10px;padding:10px 12px;border-radius:8px;border:1px solid #14532d;background:rgba(20,83,45,.25);color:#86efac;font-size:13px;">
      {{ $L('complete') }}
    </div>
  @else
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:10px;margin-top:10px;">
      @foreach($open as $port)
        @php
          $isTeeCrossBranchPort = $port->role === 'BRANCH'
              && in_array($port->component?->template_code, ['TEE', 'TEE-SKEWED', 'CROSS'], true);
        @endphp
        <div style="border:1px solid var(--line);border-radius:10px;background:var(--card);padding:10px 12px;">
          <div class="mono" style="font-size:13px;"><bdi>{{ $port->component->label() }}</bdi></div>
          <div style="color:var(--muted);font-size:12px;margin-top:2px;"><bdi>{{ $port->label() }}</bdi>
            @if($port->end_type) · {{ $port->end_type }} @endif
          </div>

          @if($editable)
          <form method="POST" action="/projects/{{ $project->code }}/piping/{{ $line->id }}/model/attach?{{ http_build_query($q) }}"
                style="margin-top:8px;display:flex;gap:6px;flex-wrap:wrap;">
            @csrf
            <input type="hidden" name="port_id" value="{{ $port->id }}">
            <select name="template_code" required
                    style="flex:1 1 60%;min-width:0;padding:5px;border-radius:6px;border:1px solid var(--line);background:var(--bg);color:inherit;font:inherit;font-size:12px;">
              @foreach($templates as $tpl)
                @continue((int) ($tpl['ports'] ?? 0) === 0)
                <option value="{{ $tpl['code'] }}">{{ $tpl['name'][$lang] ?? $tpl['name']['en'] }} ({{ $num($tpl['ports']) }})</option>
              @endforeach
            </select>
            <label style="flex:1 1 100%;min-width:160px;color:var(--muted);font-size:11px;">
              {{ $L('elbowStandard') }}
              <select name="fitting_standard" aria-label="{{ $L('elbowStandard') }}"
                      style="width:100%;margin-top:3px;padding:5px;border-radius:6px;border:1px solid var(--line);background:var(--bg);color:inherit;font:inherit;font-size:12px;">
                <option value="">—</option>
                <option value="B16.9" @selected(old('fitting_standard') === 'B16.9')>ASME B16.9-2018 · BW LR</option>
                <option value="B16.11" @selected(old('fitting_standard') === 'B16.11')>ASME B16.11-2021 · forged</option>
              </select>
              <small style="display:block;margin-top:3px;line-height:1.5;">{{ $L('elbowStandardHelp') }}</small>
            </label>
            <label style="flex:1 1 100%;min-width:160px;color:var(--muted);font-size:11px;">
              {{ $L('elbowQualifier') }}
              <select name="fitting_qualifier" aria-label="{{ $L('elbowQualifier') }}"
                      style="width:100%;margin-top:3px;padding:5px;border-radius:6px;border:1px solid var(--line);background:var(--bg);color:inherit;font:inherit;font-size:12px;">
                <option value="">—</option>
                <optgroup label="B16.9 · BW long radius">
                  <option value="90LR" @selected(old('fitting_qualifier') === '90LR')>90° LR</option>
                  <option value="45LR" @selected(old('fitting_qualifier') === '45LR')>45° LR</option>
                </optgroup>
                <optgroup label="B16.11 · angle only">
                  <option value="90" @selected(old('fitting_qualifier') === '90')>90°</option>
                  <option value="45" @selected(old('fitting_qualifier') === '45')>45°</option>
                </optgroup>
              </select>
              <small style="display:block;margin-top:3px;line-height:1.5;">{{ $L('elbowQualifierHelp') }}</small>
            </label>
            <label style="flex:1 1 48%;min-width:140px;color:var(--muted);font-size:11px;">
              {{ $L('elbowClass') }}
              <select name="fitting_class_designation" aria-label="{{ $L('elbowClass') }}"
                      style="width:100%;margin-top:3px;padding:5px;border-radius:6px;border:1px solid var(--line);background:var(--bg);color:inherit;font:inherit;font-size:12px;">
                <option value="">—</option>
                @foreach([2000, 3000, 6000, 9000] as $classDesignation)
                  <option value="{{ $classDesignation }}" @selected((string) old('fitting_class_designation') === (string) $classDesignation)>{{ $classDesignation }}</option>
                @endforeach
              </select>
              <small style="display:block;margin-top:3px;line-height:1.5;">{{ $L('elbowClassHelp') }}</small>
            </label>
            <label style="flex:1 1 48%;min-width:140px;color:var(--muted);font-size:11px;">
              {{ $L('elbowEndType') }}
              <select name="fitting_end_type" aria-label="{{ $L('elbowEndType') }}"
                      style="width:100%;margin-top:3px;padding:5px;border-radius:6px;border:1px solid var(--line);background:var(--bg);color:inherit;font:inherit;font-size:12px;">
                <option value="">—</option>
                <option value="BW" @selected(old('fitting_end_type') === 'BW')>BW</option>
                <option value="SW" @selected(old('fitting_end_type') === 'SW')>SW</option>
                <option value="SC" @selected(old('fitting_end_type') === 'SC')>SC · threaded</option>
              </select>
              <small style="display:block;margin-top:3px;line-height:1.5;">{{ $L('elbowEndTypeHelp') }}</small>
            </label>
            @if($branchRoots->isNotEmpty() || $isTeeCrossBranchPort)
              <label style="flex:1 1 45%;min-width:140px;color:var(--muted);font-size:11px;">
                {{ $L('lineowner') }}
                <select name="line_owner"
                        style="width:100%;margin-top:3px;padding:5px;border-radius:6px;border:1px solid var(--line);background:var(--bg);color:inherit;font:inherit;font-size:12px;">
                  <option value="BRANCH" @selected(old('line_owner', 'BRANCH') === 'BRANCH')>{{ $L('ownerBranch') }}</option>
                  <option value="HEADER" @selected(old('line_owner') === 'HEADER')>{{ $L('ownerHeader') }}</option>
                </select>
              </label>
              @if($branchRoots->isNotEmpty())
                <label style="flex:1 1 45%;min-width:140px;color:var(--muted);font-size:11px;">
                  {{ $L('branchroot') }}
                  <select name="branch_root_joint_id"
                          style="width:100%;margin-top:3px;padding:5px;border-radius:6px;border:1px solid var(--line);background:var(--bg);color:inherit;font:inherit;font-size:12px;">
                    <option value="">—</option>
                    @foreach($branchRoots as $root)
                      <option value="{{ $root->id }}" @selected(old('branch_root_joint_id') === $root->id)>
                        {{ $root->branchHeaderComponent?->line?->line_number ?? '?' }} · {{ $root->joint_type }} · {{ $num($root->displayNumber() ?? '—') }}
                      </option>
                    @endforeach
                  </select>
                </label>
              @endif
              @if($isTeeCrossBranchPort)
                <label style="flex:1 1 100%;min-width:140px;color:var(--muted);font-size:11px;">
                  {{ $L('ownerHeaderLine') }}
                  <select name="header_line_id"
                          style="width:100%;margin-top:3px;padding:5px;border-radius:6px;border:1px solid var(--line);background:var(--bg);color:inherit;font:inherit;font-size:12px;">
                    <option value="">—</option>
                    @foreach($ownerLines as $candidateLine)
                      <option value="{{ $candidateLine->id }}" @selected(old('header_line_id') === $candidateLine->id)>
                        {{ $candidateLine->line_number }}{{ $candidateLine->subsystem?->code ? ' · '.$candidateLine->subsystem->code : '' }}
                      </option>
                    @endforeach
                  </select>
                </label>
              @endif
              @if($branchRoots->isNotEmpty())
                <small style="flex:1 1 100%;color:var(--muted);font-size:10px;">{{ $L('ownerHelp') }}</small>
              @endif
              @if($isTeeCrossBranchPort)
                <small style="flex:1 1 100%;color:var(--muted);font-size:10px;">{{ $L('ownerTeeCrossHelp') }}</small>
              @endif
              <small style="flex:1 1 100%;color:var(--muted);font-size:10px;">{{ $L('ownerScopeHelp') }}</small>
            @endif
            <button type="submit"
                    style="padding:5px 12px;border-radius:6px;border:1px solid var(--line);background:var(--bg);color:inherit;font:inherit;font-size:12px;cursor:pointer;">
              {{ $L('attachbtn') }}
            </button>
          </form>
          @endif
        </div>
      @endforeach
    </div>
    <p style="color:var(--muted);font-size:11px;margin-top:8px;">{{ $L('inherit') }}</p>
  @endif

  @if($editable)
    <h2 style="margin-top:28px;font-size:16px;">{{ $L('wallFormTitle') }}</h2>
    @if($wallHeaders->isEmpty())
      <p style="color:var(--muted);font-size:12px;margin-top:8px;">{{ $L('wallNoHeader') }}</p>
    @elseif($wallBranchPorts->isEmpty() && $wallOlets->isEmpty())
      <p style="color:var(--muted);font-size:12px;margin-top:8px;">{{ $L('wallNoCandidates') }}</p>
    @else
      @php $defaultWallKind = $wallBranchPorts->isNotEmpty() ? 'P2P' : 'OLET'; @endphp
      <form method="POST" action="/projects/{{ $project->code }}/piping/{{ $line->id }}/model/wall?{{ http_build_query($q) }}"
            style="margin-top:10px;padding:12px;border:1px solid var(--line);border-radius:10px;background:var(--card);display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:9px;">
        @csrf
        <label style="color:var(--muted);font-size:11px;">{{ $L('wallKind') }}
          <select name="wall_kind" required style="width:100%;margin-top:3px;padding:6px;border-radius:6px;border:1px solid var(--line);background:var(--bg);color:inherit;font:inherit;font-size:12px;">
            <option value="P2P" @selected(old('wall_kind', $defaultWallKind) === 'P2P') @disabled($wallBranchPorts->isEmpty())>{{ $L('wallP2p') }}</option>
            <option value="OLET" @selected(old('wall_kind', $defaultWallKind) === 'OLET') @disabled($wallOlets->isEmpty())>{{ $L('wallOlet') }}</option>
          </select>
        </label>
        <label style="color:var(--muted);font-size:11px;">{{ $L('wallBranchPort') }}
          <select name="branch_port_id" style="width:100%;margin-top:3px;padding:6px;border-radius:6px;border:1px solid var(--line);background:var(--bg);color:inherit;font:inherit;font-size:12px;">
            <option value="">{{ $L('wallSelect') }}</option>
            @foreach($wallBranchPorts as $port)
              <option value="{{ $port->id }}" @selected(old('branch_port_id') === $port->id)>
                {{ $port->component?->label() }} · {{ $port->label() }}
              </option>
            @endforeach
          </select>
        </label>
        <label style="color:var(--muted);font-size:11px;">{{ $L('wallOletComponent') }}
          <select name="olet_component_id" style="width:100%;margin-top:3px;padding:6px;border-radius:6px;border:1px solid var(--line);background:var(--bg);color:inherit;font:inherit;font-size:12px;">
            <option value="">{{ $L('wallSelect') }}</option>
            @foreach($wallOlets as $olet)
              <option value="{{ $olet->id }}" @selected(old('olet_component_id') === $olet->id)>{{ $olet->label() }}</option>
            @endforeach
          </select>
        </label>
        <label style="color:var(--muted);font-size:11px;">{{ $L('wallHeader') }}
          <select name="header_component_id" required style="width:100%;margin-top:3px;padding:6px;border-radius:6px;border:1px solid var(--line);background:var(--bg);color:inherit;font:inherit;font-size:12px;">
            <option value="">{{ $L('wallSelect') }}</option>
            @foreach($wallHeaders as $header)
              <option value="{{ $header->id }}" @selected(old('header_component_id') === $header->id)>
                {{ $header->line?->line_number ?? '?' }} · {{ $header->label() }} ({{ $num($header->length_mm) }} mm)
              </option>
            @endforeach
          </select>
        </label>
        <label style="color:var(--muted);font-size:11px;">{{ $L('wallBranchKind') }}
          <select name="branch_kind" style="width:100%;margin-top:3px;padding:6px;border-radius:6px;border:1px solid var(--line);background:var(--bg);color:inherit;font:inherit;font-size:12px;">
            <option value="STUB_IN" @selected(old('branch_kind', 'STUB_IN') === 'STUB_IN')>{{ $L('wallStubIn') }}</option>
            <option value="STUB_ON" @selected(old('branch_kind') === 'STUB_ON')>{{ $L('wallStubOn') }}</option>
          </select>
        </label>
        <label style="color:var(--muted);font-size:11px;">{{ $L('lineowner') }}
          <select name="line_owner" required style="width:100%;margin-top:3px;padding:6px;border-radius:6px;border:1px solid var(--line);background:var(--bg);color:inherit;font:inherit;font-size:12px;">
            <option value="BRANCH" @selected(old('line_owner', 'BRANCH') === 'BRANCH')>{{ $L('ownerBranch') }}</option>
            <option value="HEADER" @selected(old('line_owner') === 'HEADER')>{{ $L('ownerHeader') }}</option>
          </select>
        </label>
        <label style="color:var(--muted);font-size:11px;">{{ $L('wallStation') }}
          <input type="number" name="station_mm" min="0" step="any" value="{{ old('station_mm') }}" required style="width:100%;box-sizing:border-box;margin-top:3px;padding:6px;border-radius:6px;border:1px solid var(--line);background:var(--bg);color:inherit;font:inherit;font-size:12px;">
        </label>
        <label style="color:var(--muted);font-size:11px;">{{ $L('wallOffset') }}
          <input type="number" name="offset_mm" step="any" value="{{ old('offset_mm', '0') }}" style="width:100%;box-sizing:border-box;margin-top:3px;padding:6px;border-radius:6px;border:1px solid var(--line);background:var(--bg);color:inherit;font:inherit;font-size:12px;">
        </label>
        <label style="color:var(--muted);font-size:11px;">{{ $L('wallBeta') }}
          <input type="number" name="branch_longitudinal_angle_deg" min="45" max="90" step="0.01" value="{{ old('branch_longitudinal_angle_deg') }}" style="width:100%;box-sizing:border-box;margin-top:3px;padding:6px;border-radius:6px;border:1px solid var(--line);background:var(--bg);color:inherit;font:inherit;font-size:12px;">
        </label>
        <small style="grid-column:1/-1;color:var(--muted);font-size:10px;">{{ $L('wallBetaHelp') }}</small>
        <button type="submit" style="align-self:end;padding:7px 12px;border-radius:6px;border:1px solid var(--line);background:var(--bg);color:inherit;font:inherit;font-size:12px;cursor:pointer;">
          {{ $L('wallCreate') }}
        </button>
        <small style="grid-column:1/-1;color:var(--muted);font-size:10px;">{{ $L('ownerScopeHelp') }}</small>
      </form>
    @endif
  @endif

  @if($editable && $branchPadRoots->isNotEmpty())
    <h2 style="margin-top:24px;font-size:15px;">{{ $L('padTitle') }}</h2>
    <p style="color:var(--muted);font-size:11px;line-height:1.7;margin:5px 0;">{{ $L('padHelp') }}</p>
    <form method="POST" action="/projects/{{ $project->code }}/piping/{{ $line->id }}/model/pads?{{ http_build_query($q) }}"
          style="margin-top:8px;padding:10px;border:1px solid var(--line);border-radius:8px;background:var(--card);display:flex;gap:8px;align-items:end;flex-wrap:wrap;">
      @csrf
      <label style="flex:1 1 260px;color:var(--muted);font-size:11px;">{{ $L('padRoot') }}
        <select name="branch_root_joint_id" required style="width:100%;margin-top:3px;padding:6px;border-radius:6px;border:1px solid var(--line);background:var(--bg);color:inherit;font:inherit;font-size:12px;">
          <option value="">{{ $L('wallSelect') }}</option>
          @foreach($branchPadRoots as $root)
            <option value="{{ $root->id }}" @selected(old('branch_root_joint_id') === $root->id)>
              {{ $root->branchHeaderComponent?->line?->line_number ?? '?' }} · {{ $root->joint_type }} · {{ $num($root->displayNumber() ?? '—') }}
            </option>
          @endforeach
        </select>
      </label>
      <button type="submit" style="padding:6px 12px;border-radius:6px;border:1px solid var(--line);background:var(--bg);color:inherit;font:inherit;font-size:12px;cursor:pointer;">{{ $L('padInstall') }}</button>
      <small style="flex:1 1 100%;color:var(--muted);font-size:10px;">{{ $L('padRuleRequired') }}</small>
    </form>
  @elseif($editable && $branchRoots->contains(fn ($root) => in_array($root->joint_type, ['BRANCH_STUB_IN', 'BRANCH_STUB_ON'], true)))
    <h2 style="margin-top:24px;font-size:15px;">{{ $L('padTitle') }}</h2>
    <p style="color:var(--muted);font-size:11px;">{{ $L('padNone') }}</p>
  @endif

  @if($branchPads->isNotEmpty())
    <h3 style="margin-top:20px;font-size:14px;">{{ $L('padList') }}</h3>
    <div style="display:grid;gap:8px;margin-top:8px;">
      @foreach($branchPads as $pad)
        <div style="padding:10px 12px;border:1px solid var(--line);border-radius:8px;background:var(--card);font-size:12px;">
          <strong><bdi>{{ $pad->component?->label() }}</bdi></strong>
          <span style="color:var(--muted);">· {{ $L('padThickness') }} <bdi>{{ $num($pad->pad_thickness_mm) }} mm</bdi></span>
          <span style="color:var(--muted);">· {{ $L('padOwner') }} <bdi>{{ $pad->headerLine?->line_number ?? '—' }}</bdi></span>
          <div style="margin-top:5px;color:var(--muted);">
            {{ $L('padMajorAxis') }}: <bdi>{{ $num($pad->pad_major_axis_mm) }} mm</bdi>
            <span style="color:var(--line);">|</span>
            {{ $L('padMinorAxis') }}: <bdi>{{ $num($pad->pad_minor_axis_mm) }} mm</bdi>
            <span style="color:var(--line);">|</span>
            {{ $L('padZoneHalfWidth') }}: <bdi>{{ $num($pad->pad_geometry_d2_mm) }} mm</bdi>
            <span style="color:var(--line);">|</span>
            {{ $L('padBeta') }}: <bdi>{{ $num($pad->pad_geometry_beta_deg) }}°</bdi>
          </div>
          <div style="margin-top:4px;color:var(--muted);font-size:11px;line-height:1.6;">{{ $L('padGeometryNote') }}</div>
          @include('piping.partials.branch-pad-3d', ['pad' => $pad])
          <div style="margin-top:5px;color:var(--muted);">
            {{ $L('padHeaderJoint') }}: <bdi>{{ $num($pad->headerJoint?->displayNumber() ?? '—') }}</bdi>
            <span style="color:var(--line);">|</span>
            {{ $L('padBranchJoint') }}: <bdi>{{ $num($pad->branchJoint?->displayNumber() ?? '—') }}</bdi>
          </div>
          @include('piping.partials.branch-pad-weld-requirements', ['pad' => $pad])
        </div>
      @endforeach
    </div>
  @endif

  {{-- ------------------------------------------------ components -------- --}}
  <h2 style="margin-top:28px;font-size:16px;">{{ $L('title') }}
    <span style="font-weight:400;font-size:11.5px;color:var(--muted);margin-inline-start:10px;">
      <span style="color:#86efac;">●</span> {{ $fa ? 'متصل' : 'connected' }}
      &nbsp;<span style="color:#fcd34d;">○</span> {{ $fa ? 'باز' : 'open' }}
    </span>
  </h2>

  <table data-tt style="margin-top:10px;">
    <thead>
      <tr>
        <th data-sort="number">{{ $L('seq') }}</th>
        <th data-sort="text" data-facet>{{ $L('type') }}</th>
        <th data-sort="text">{{ $L('size') }}</th>
        <th data-sort="text">{{ $L('sched') }}</th>
        <th>{{ $L('ports') }}</th>
        <th data-sort="number">{{ $L('length') }}</th>
        <th>{{ $L('geometry') }}</th>
        <th>{{ $L('actions') }}</th>
      </tr>
    </thead>
    <tbody>
    @forelse($rows as $c)
      <tr>
        <td class="mono">{{ $num($c->sequence) }}</td>
        <td>{{ $tplName($c->template_code) }}
          <div style="color:var(--muted);font-size:11px;" class="mono">
            {{ $c->template_code }}
            @if($c->fitting_standard === 'B16.11')
              · B16.11-2021 · {{ $c->fitting_qualifier }}° · Class {{ $c->fitting_class_designation }} · {{ $c->ports->first()?->end_type }} both ends
            @elseif($c->fitting_qualifier)
              · {{ $c->fitting_standard === 'B16.9' ? 'B16.9-2018 · ' : '' }}{{ $c->fitting_qualifier }}
            @endif
            @if(in_array($c->template_code, ['BOLT', 'NUT'], true))
              @php
                $boltingSpec = is_array($c->bolting_specification) ? $c->bolting_specification : [];
                $autoStandard = $c->nominal_size_decimal !== null && (float) $c->nominal_size_decimal <= 24.0
                    ? 'AUTO (B16.5 ≤ NPS 24)'
                    : 'B16.47 series required';
                $boltStyle = $boltingSpec['fastener_style'] ?? null;
              @endphp
              · {{ $boltingSpec['standard_code'] ?? $autoStandard }}
              @if(!empty($boltingSpec['series'])) Series {{ $boltingSpec['series'] }} @endif
              · Class {{ $boltingSpec['pressure_class'] ?? '—' }}
              · {{ $c->template_code === 'NUT' ? 'paired with ' : '' }}{{ $boltStyle ?? 'STYLE REQUIRED' }}
              · {{ $boltingSpec['facing'] ?? 'RF' }}
            @endif
          </div>
        </td>
        <td class="mono">@if($c->nominal_size)<bdi>{{ $num($c->nominal_size) }}"</bdi>@else—@endif</td>
        <td class="mono">
          {{ $c->schedule ?? '—' }}
          @if($c->template_code === 'PIPE' && $line->pms_class_snapshot_id !== null)
            @php $check = $scheduleChecks[$c->id] ?? null; @endphp
            @if($check === null)
              <div style="font-size:11px;color:#fcd34d;">{{ $L('scheduleUnknown') }}</div>
            @elseif($check['matches'])
              <div style="font-size:11px;color:#86efac;">{{ $L('scheduleMatches') }}</div>
            @else
              <div style="font-size:11px;color:#fca5a5;">{{ $L('scheduleDiffers') }} · {{ $L('expected') }}: {{ $check['expected'] }}</div>
              @if(isset($pendingScheduleRequests[$c->id]))
                <div style="font-size:11px;color:#fcd34d;">{{ $L('reviewPending') }}</div>
                @if($pendingScheduleRequests[$c->id]['remedy'] === 'INTERNAL_TAPER_PROPOSED')
                  <div style="font-size:11px;color:#fcd34d;">{{ $L('taperProposal') }}</div>
                @endif
              @elseif($canCapture && $c->company_id === $user->company_id && $line->company_id === $user->company_id)
                <form method="POST" action="/projects/{{ $project->code }}/piping/{{ $line->id }}/model/{{ $c->id }}/request-review?{{ http_build_query($q) }}" style="margin-top:6px;">
                  @csrf
                  @if($check['taper_eligible'])
                    <select name="proposed_remedy" aria-label="{{ $L('taperProposal') }}"
                            style="width:100%;min-width:170px;background:var(--bg);color:inherit;border:1px solid var(--line);border-radius:6px;">
                      <option value="UNDETERMINED">{{ $L('remedyUndetermined') }}</option>
                      <option value="INTERNAL_TAPER_PROPOSED">{{ $L('taperProposal') }}</option>
                    </select>
                  @endif
                  <textarea name="reason" required minlength="10" maxlength="4000" rows="2"
                            placeholder="{{ $L('requestReason') }}" aria-label="{{ $L('requestReason') }}"
                            style="width:100%;min-width:170px;background:var(--bg);color:inherit;border:1px solid var(--line);border-radius:6px;"></textarea>
                  <button type="submit" style="font:inherit;font-size:11px;cursor:pointer;">{{ $L('requestReview') }}</button>
                </form>
              @endif
            @endif
          @endif
          @if(($requestHistory[$c->id] ?? collect())->isNotEmpty())
            <details style="margin-top:8px;font-size:11px;">
              <summary>{{ $L('requestHistory') }} ({{ $num($requestHistory[$c->id]->count()) }})</summary>
              @foreach($requestHistory[$c->id] as $entry)
                <div style="border-top:1px solid var(--line);padding:5px 0;white-space:normal;">
                  <bdi>{{ $entry->created_at }}</bdi> ·
                  @if($entry->nps_at_request)<bdi>{{ $num($entry->nps_at_request) }}" (DN{{ $num($entry->dn_at_request) }})</bdi> · @endif
                  {{ $entry->actual_schedule }} / {{ $entry->expected_schedule }}
                  @if($entry->actual_schedule !== $c->schedule || $entry->pms_class_snapshot_id !== $line->pms_class_snapshot_id
                      || $entry->nps_at_request !== $c->nominal_size)
                    <div style="color:#fcd34d;">{{ $L('previousValue') }}</div>
                  @elseif(! isset($scheduleChecks[$c->id]) || $entry->expected_schedule !== $scheduleChecks[$c->id]['expected']
                      || (int) $entry->dn_at_request !== $scheduleChecks[$c->id]['dn'])
                    <div style="color:#fcd34d;">{{ $L('unverifiedPmsClaim') }}</div>
                  @endif
                  @if($entry->proposed_remedy === 'INTERNAL_TAPER_PROPOSED')
                    <div>{{ $L('taperProposal') }}</div>
                  @endif
                  <div>{{ $entry->reason }}</div>
                  @if($entry->decision_id !== null)
                    <div style="color:#fcd34d;">{{ $L('reviewRecorded') }}</div>
                  @else
                    <div style="color:#fcd34d;">{{ $L('reviewPending') }}</div>
                  @endif
                  @foreach($reportHistory[$entry->id] ?? [] as $report)
                    <div>{{ $report->kind }} ·
                      @if($report->origin === 'IN_SYSTEM')
                        {{ $L('internalDraft') }}
                      @else
                        {{ $L('externalMetadata') }} · <bdi>{{ $report->report_number }}</bdi>
                        <details style="margin:4px 0 8px 12px;">
                          <summary>{{ $L('reportDetails') }}</summary>
                          <div>{{ $L('reportNumber') }}: <bdi>{{ $report->report_number }}</bdi></div>
                          @if($report->report_revision !== null)
                            <div>{{ $L('reportRevision') }}: <bdi>{{ $report->report_revision }}</bdi></div>
                          @endif
                          <div>{{ $L('reportIssuer') }}: {{ $report->reported_issuer }}</div>
                          <div>{{ $L('reportSigner') }}: {{ $report->reported_signer }}</div>
                          <div>{{ $L('reportCapacity') }}: {{ $report->reported_signer_capacity }}</div>
                          <div>{{ $L('reportIssuedAt') }}: <bdi>{{ substr((string) $report->reported_issued_at, 0, 10) }}</bdi></div>
                          <div>{{ $L('reportSignedAt') }}: <bdi>{{ substr((string) $report->reported_signed_at, 0, 10) }}</bdi></div>
                          <div>{{ $L('reportRegister') }}: <bdi>{{ $report->external_register_ref }}</bdi></div>
                          <div>{{ $L('reportRecordedAt') }}: <bdi>{{ $report->created_at }}</bdi></div>
                          <div>{{ $L('reportRecorder') }}: <bdi>{{ $report->recorded_by }}</bdi></div>
                        </details>
                      @endif
                    </div>
                  @endforeach
                  @if($canCapture && $c->company_id === $user->company_id && $line->company_id === $user->company_id)
                    @if($entry->nps_at_request !== null && $entry->nps_at_request === $c->nominal_size
                        && isset($scheduleChecks[$c->id])
                        && (int) $entry->dn_at_request === $scheduleChecks[$c->id]['dn']
                        && $entry->expected_schedule === $scheduleChecks[$c->id]['expected']
                        && $entry->actual_schedule === $c->schedule && $entry->pms_class_snapshot_id === $line->pms_class_snapshot_id)
                      <form method="POST" action="/projects/{{ $project->code }}/piping/{{ $line->id }}/model/reports/{{ $entry->id }}/draft?{{ http_build_query($q) }}" style="margin-top:6px;">
                        @csrf
                        <select name="kind" aria-label="TQ/NCR"><option value="TQ">TQ</option><option value="NCR">NCR</option></select>
                        <button type="submit">{{ $L('captureDraft') }}</button>
                      </form>
                    @endif
                    <details style="margin-top:6px;">
                      <summary>{{ $L('captureExternal') }}</summary>
                      <form method="POST" action="/projects/{{ $project->code }}/piping/{{ $line->id }}/model/reports/{{ $entry->id }}/external?{{ http_build_query($q) }}" style="display:grid;gap:5px;max-width:330px;margin-top:5px;">
                        @csrf
                        <select name="kind" aria-label="TQ/NCR"><option value="TQ">TQ</option><option value="NCR">NCR</option></select>
                        <input name="report_number" required maxlength="160" placeholder="{{ $L('reportNumber') }}" aria-label="{{ $L('reportNumber') }}">
                        <input name="report_revision" maxlength="64" placeholder="{{ $L('reportRevision') }}" aria-label="{{ $L('reportRevision') }}">
                        <input name="reported_issuer" required maxlength="200" placeholder="{{ $L('reportIssuer') }}" aria-label="{{ $L('reportIssuer') }}">
                        <input name="reported_signer" required maxlength="200" placeholder="{{ $L('reportSigner') }}" aria-label="{{ $L('reportSigner') }}">
                        <input name="reported_signer_capacity" required maxlength="200" placeholder="{{ $L('reportCapacity') }}" aria-label="{{ $L('reportCapacity') }}">
                        <label>{{ $L('reportIssuedAt') }} <input type="date" name="reported_issued_at" required></label>
                        <label>{{ $L('reportSignedAt') }} <input type="date" name="reported_signed_at" required></label>
                        <input name="external_register_ref" required maxlength="512" placeholder="{{ $L('reportRegister') }}" aria-label="{{ $L('reportRegister') }}">
                        <button type="submit">{{ $L('captureExternal') }}</button>
                      </form>
                    </details>
                  @endif
                </div>
              @endforeach
            </details>
          @endif
        </td>
        <td style="font-size:12px;">
          @foreach($c->ports as $p)
            {{-- Open vs connected must be legible at a glance, and colour
                 alone does not do it: on a dark background the two pills were
                 near-identical in a screenshot, and a colour-blind reader gets
                 nothing from green-vs-grey either. So the OPEN state also
                 carries a dashed border and a bullet glyph. --}}
            <span style="display:inline-block;margin:1px 3px 1px 0;padding:1px 7px;border-radius:999px;font-size:11px;
                         border:1px {{ $p->is_connected ? 'solid #15803d' : 'dashed #f59e0b' }};
                         background:{{ $p->is_connected ? 'rgba(21,128,61,.28)' : 'rgba(245,158,11,.12)' }};
                         color:{{ $p->is_connected ? '#86efac' : '#fcd34d' }};"
                  title="{{ $p->is_connected ? ($fa ? 'متصل' : 'connected') : ($fa ? 'باز' : 'open') }}">
              {{-- bdi, because this is a latin-and-digits token inside an RTL
                   paragraph: without it the trailing inch mark is reordered to
                   the front and the pill reads  "P2 RUN 6  in Farsi. --}}
              {{ $p->is_connected ? '●' : '○' }}
              <bdi>P{{ $num($p->seq) }} {{ $p->role }}{{ $p->nominal_size ? ' '.$num($p->nominal_size).'"' : '' }}</bdi>
            </span>
          @endforeach
        </td>
        <td class="mono">{{ $c->length_mm ? $num(rtrim(rtrim(number_format((float) $c->length_mm, 1, '.', ''), '0'), '.')) : '—' }}</td>
        <td style="min-width:250px;max-width:420px;white-space:normal;">
          @include('piping.partials.component-geometry', [
            'component' => $c,
            'geometry' => $componentGeometry[$c->id] ?? ['status' => 'UNRESOLVED', 'reason' => 'GEOMETRY_NOT_AVAILABLE', 'ports' => []],
          ])
        </td>
        <td>
          @if($editable)
          <form method="POST" action="/projects/{{ $project->code }}/piping/{{ $line->id }}/model/{{ $c->id }}/delete?{{ http_build_query($q) }}"
                onsubmit="return confirm('{{ $L('remove') }}?')">
            @csrf
            <button type="submit"
                    style="padding:4px 10px;border-radius:6px;border:1px solid var(--line);background:transparent;color:#fca5a5;font:inherit;font-size:12px;cursor:pointer;">
              {{ $L('remove') }}
            </button>
          </form>
          @endif
        </td>
      </tr>
    @empty
      <tr><td colspan="8" style="color:var(--muted);">{{ $L('none') }}</td></tr>
    @endforelse
    </tbody>
  </table>

  {{-- ------------------------------------------------ bolting reconciliation -- --}}
  <section style="margin-top:22px;padding:14px;border:1px solid var(--line);border-radius:10px;background:var(--card);">
    <h2 style="margin:0 0 5px;font-size:15px;">{{ $fa ? 'تطبیق تعداد پیچ و مهره فلنج' : 'Flange bolting take-off reconciliation' }}</h2>
    <p style="color:var(--muted);font-size:11.5px;line-height:1.7;margin:0 0 10px;">
      {{ $fa ? 'تعداد اتصال‌ها را صریح وارد کنید؛ سیستم آن را از تعداد فلنج‌ها حدس نمی‌زند. هر اتصال شامل دو فلنج و یک مجموعه پیچ است. این بررسی فقط کف مرجع و اضافه‌تعداد را تطبیق می‌دهد؛ MTO تولید نمی‌کند و طول مرجعِ تأییدنشده تأیید مهندسی نیست.' : 'State the joint count explicitly; it is never inferred from flange count. One joint means two flanges and one bolt set. This checks reference floors and allowance only: it does not generate MTO lines, and the unverified length floor is not engineering approval.' }}
    </p>

    @if(session()->has('bolting_reconciliation'))
      @php
        $boltingResult = session('bolting_reconciliation');
        $boltingResultStatus = $boltingResult['status'] ?? 'UNKNOWN';
        $boltingResultColor = $boltingResultStatus === 'ADEQUATE_WITH_ALLOWANCE'
            ? '#86efac'
            : (in_array($boltingResultStatus, ['UNAVAILABLE', 'BELOW_REFERENCE_FLOOR'], true) ? '#fca5a5' : '#fcd34d');
        $boltingFloor = is_array($boltingResult['floor'] ?? null) ? $boltingResult['floor'] : null;
        $boltingAssessment = is_array($boltingResult['assessment'] ?? null) ? $boltingResult['assessment'] : [];
        $boltingAllowance = is_array($boltingResult['allowance'] ?? null) ? $boltingResult['allowance'] : [];
      @endphp
      <div role="status" style="margin:0 0 12px;padding:10px 12px;border:1px solid var(--line);border-radius:8px;background:rgba(15,23,42,.28);font-size:11px;line-height:1.75;">
        <strong style="color:{{ $boltingResultColor }};">{{ $fa ? 'وضعیت' : 'Status' }}: {{ $boltingResultStatus }}</strong>
        · {{ $fa ? 'تعداد اتصال صریح' : 'explicit joints' }}: <bdi>{{ $num($boltingResult['joint_count'] ?? '—') }}</bdi>
        @if($boltingFloor)
          <div>
            <bdi>{{ $boltingFloor['standard'] ?? '—' }}{{ !empty($boltingFloor['series']) ? ' Series '.$boltingFloor['series'] : '' }} · Class {{ $boltingFloor['resolved_class'] ?? '—' }} · NPS {{ $boltingFloor['nps'] ?? '—' }} · {{ $boltingFloor['facing'] ?? '—' }} · {{ $boltingFloor['fastener_style'] ?? '—' }}</bdi>
          </div>
          <div>
            {{ $fa ? 'کف هر اتصال' : 'Per-joint floor' }}:
            <bdi>{{ $num($boltingFloor['bolts_per_joint'] ?? '—') }} bolts × Ø{{ $boltingFloor['bolt_diameter_in'] ?? '—' }} in</bdi>
            · <bdi>{{ $num($boltingFloor['nuts_per_joint'] ?? '—') }} nuts</bdi>
            · {{ $fa ? 'الزام مهره در هر پیچ' : 'nuts per bolt' }}: <bdi>{{ $num($boltingFloor['nuts_per_bolt'] ?? '—') }}</bdi>
          </div>
          <div>
            {{ $fa ? 'مجموع کف پیچ‌ها' : 'Aggregate bolt floor' }}: <bdi>{{ $num($boltingAssessment['bolts']['floor'] ?? '—') }}</bdi>
            · {{ $fa ? 'با اضافه‌تعداد' : 'with allowance' }}: <bdi>{{ $num($boltingAssessment['bolts']['required_with_allowance'] ?? '—') }}</bdi>
            · {{ $fa ? 'سفارش' : 'ordered' }}: <bdi>{{ $num($boltingAssessment['bolts']['ordered'] ?? '—') }}</bdi>
          </div>
          <div>
            {{ $fa ? 'مجموع کف مهره‌ها' : 'Aggregate nut floor' }}: <bdi>{{ $num($boltingAssessment['nuts']['floor'] ?? '—') }}</bdi>
            · {{ $fa ? 'با اضافه‌تعداد' : 'with allowance' }}: <bdi>{{ $num($boltingAssessment['nuts']['required_with_allowance'] ?? '—') }}</bdi>
            · {{ $fa ? 'سفارش' : 'ordered' }}: <bdi>{{ $num($boltingAssessment['nuts']['ordered'] ?? '—') }}</bdi>
            · {{ $fa ? 'اضافه‌تعداد' : 'allowance' }}: <bdi>{{ $num($boltingAllowance['percent'] ?? 0) }}%</bdi>
          </div>
          <div>
            {{ $fa ? 'قطر' : 'Diameter' }}: <bdi>{{ $boltingAssessment['diameter']['status'] ?? '—' }}</bdi>
            · {{ $fa ? 'طول' : 'Length' }}: <bdi>{{ $boltingAssessment['length']['status'] ?? '—' }}</bdi>
            · {{ $fa ? 'حداقل غربالگری طول' : 'unverified length screening floor' }}: <bdi>{{ $num($boltingFloor['minimum_bolt_length_mm'] ?? '—') }} mm</bdi>
          </div>
          <small style="color:var(--muted);">
            {{ $fa ? 'ردیف مرجع' : 'Reference row' }}: <bdi>{{ $boltingFloor['source_row'] ?? '—' }}</bdi>
            @if(!empty($boltingFloor['source_read_on'])) · {{ $fa ? 'تاریخ ثبت' : 'read on' }}: <bdi>{{ $boltingFloor['source_read_on'] }}</bdi> @endif
            · {{ $boltingFloor['source_row_verified'] ? ($fa ? 'ردیف بررسی شده' : 'row verified') : ($fa ? 'ردیف بررسی نشده' : 'row not verified') }}
            · {{ $fa ? 'کف طول مهندسی‌تأیید نیست' : 'length floor not engineering-verified' }}
          </small>
        @endif
        @if(!empty($boltingResult['findings']))
          <ul style="margin:5px 0 0;padding-inline-start:20px;color:var(--muted);">
            @foreach($boltingResult['findings'] as $boltingFinding)
              <li><bdi>{{ str_replace('_', ' ', $boltingFinding) }}</bdi></li>
            @endforeach
          </ul>
        @endif
      </div>
    @endif

    <form method="POST" action="{{ route('piping.model.bolting-reconciliation', ['projectCode' => $project->code, 'lineId' => $line->id]) }}?{{ http_build_query($q) }}"
          style="display:grid;grid-template-columns:repeat(auto-fit,minmax(145px,1fr));gap:9px;align-items:end;">
      @csrf
      <label style="font-size:11px;color:var(--muted);">
        {{ $fa ? 'سایز اسمی' : 'Nominal size' }}
        <select name="nps" required style="width:100%;margin-top:3px;padding:6px;border-radius:6px;border:1px solid var(--line);background:var(--bg);color:inherit;font:inherit;font-size:12px;">
          <option value="">—</option>
          @foreach($sizes as $s)
            <option value="{{ $s }}" @selected(old('nps', $line->nominal_size) === $s)>{{ $inch($s) }}</option>
          @endforeach
        </select>
      </label>
      <label style="font-size:11px;color:var(--muted);">
        {{ $fa ? 'کلاس فشار فلنج' : 'Flange pressure class' }}
        <select name="pressure_class" required style="width:100%;margin-top:3px;padding:6px;border-radius:6px;border:1px solid var(--line);background:var(--bg);color:inherit;font:inherit;font-size:12px;">
          <option value="">—</option>
          @foreach([75,150,300,400,600,900,1500,2500] as $pressureClass)
            <option value="{{ $pressureClass }}" @selected((string) old('pressure_class') === (string) $pressureClass)>{{ $pressureClass }}#</option>
          @endforeach
        </select>
      </label>
      <label style="font-size:11px;color:var(--muted);">
        {{ $fa ? 'استاندارد' : 'Standard' }}
        <select name="standard_code" style="width:100%;margin-top:3px;padding:6px;border-radius:6px;border:1px solid var(--line);background:var(--bg);color:inherit;font:inherit;font-size:12px;">
          <option value="">{{ $fa ? 'خودکار ≤ NPS 24؛ سری برای B16.47' : 'Auto ≤ NPS 24; choose series for B16.47' }}</option>
          <option value="B16.5" @selected(old('standard_code') === 'B16.5')>ASME B16.5</option>
          <option value="B16.47" @selected(old('standard_code') === 'B16.47')>ASME B16.47</option>
        </select>
      </label>
      <label style="font-size:11px;color:var(--muted);">
        {{ $fa ? 'سری B16.47 (الزامی برای فلنج بزرگ)' : 'B16.47 series (required for large flanges)' }}
        <select name="series" style="width:100%;margin-top:3px;padding:6px;border-radius:6px;border:1px solid var(--line);background:var(--bg);color:inherit;font:inherit;font-size:12px;">
          <option value="">—</option>
          <option value="A" @selected(old('series') === 'A')>Series A</option>
          <option value="B" @selected(old('series') === 'B')>Series B</option>
        </select>
      </label>
      <label style="font-size:11px;color:var(--muted);">
        {{ $fa ? 'رویه فلنج' : 'Flange facing' }}
        <select name="fastener_facing" required style="width:100%;margin-top:3px;padding:6px;border-radius:6px;border:1px solid var(--line);background:var(--bg);color:inherit;font:inherit;font-size:12px;">
          <option value="RF" @selected(old('fastener_facing', 'RF') === 'RF')>RF</option>
          <option value="RJ" @selected(old('fastener_facing') === 'RJ')>RJ / RTJ</option>
          <option value="MFM" @selected(old('fastener_facing') === 'MFM')>MFM</option>
          <option value="TG" @selected(old('fastener_facing') === 'TG')>TG</option>
        </select>
      </label>
      <label style="font-size:11px;color:var(--muted);">
        {{ $fa ? 'سبک پیچ' : 'Fastener style' }}
        <select name="fastener_style" required style="width:100%;margin-top:3px;padding:6px;border-radius:6px;border:1px solid var(--line);background:var(--bg);color:inherit;font:inherit;font-size:12px;">
          <option value="STUD" @selected(old('fastener_style', 'STUD') === 'STUD')>STUD · 2 nuts/bolt</option>
          <option value="MACHINE" @selected(old('fastener_style') === 'MACHINE')>MACHINE · 1 nut/bolt</option>
        </select>
      </label>
      <label style="font-size:11px;color:var(--muted);">
        {{ $fa ? 'تعداد اتصال‌ها (صریح)' : 'Explicit joint count' }}
        <input name="joint_count" type="number" required min="1" max="1000000" step="1" value="{{ old('joint_count') }}" style="width:100%;margin-top:3px;padding:6px;border-radius:6px;border:1px solid var(--line);background:var(--bg);color:inherit;font:inherit;font-size:12px;">
      </label>
      <label style="font-size:11px;color:var(--muted);">
        {{ $fa ? 'تعداد پیچ سفارش‌شده' : 'Ordered bolts' }}
        <input name="ordered_bolt_quantity" type="number" min="0" step="1" value="{{ old('ordered_bolt_quantity') }}" style="width:100%;margin-top:3px;padding:6px;border-radius:6px;border:1px solid var(--line);background:var(--bg);color:inherit;font:inherit;font-size:12px;">
      </label>
      <label style="font-size:11px;color:var(--muted);">
        {{ $fa ? 'تعداد مهره سفارش‌شده' : 'Ordered nuts' }}
        <input name="ordered_nut_quantity" type="number" min="0" step="1" value="{{ old('ordered_nut_quantity') }}" style="width:100%;margin-top:3px;padding:6px;border-radius:6px;border:1px solid var(--line);background:var(--bg);color:inherit;font:inherit;font-size:12px;">
      </label>
      <label style="font-size:11px;color:var(--muted);">
        {{ $fa ? 'اضافه‌تعداد (%)' : 'Allowance (%)' }}
        <input name="allowance_percent" type="number" required min="0" max="1000" step="any" value="{{ old('allowance_percent', 0) }}" style="width:100%;margin-top:3px;padding:6px;border-radius:6px;border:1px solid var(--line);background:var(--bg);color:inherit;font:inherit;font-size:12px;">
      </label>
      <label style="font-size:11px;color:var(--muted);">
        {{ $fa ? 'قطر سفارش‌شده (اینچ)' : 'Ordered bolt diameter (in)' }}
        <input name="ordered_bolt_diameter_in" maxlength="16" placeholder="e.g. 5/8" value="{{ old('ordered_bolt_diameter_in') }}" style="width:100%;margin-top:3px;padding:6px;border-radius:6px;border:1px solid var(--line);background:var(--bg);color:inherit;font:inherit;font-size:12px;">
      </label>
      <label style="font-size:11px;color:var(--muted);">
        {{ $fa ? 'طول سفارش‌شده (میلی‌متر)' : 'Ordered bolt length (mm)' }}
        <input name="ordered_bolt_length_mm" type="number" min="0.001" max="100000000" step="any" value="{{ old('ordered_bolt_length_mm') }}" style="width:100%;margin-top:3px;padding:6px;border-radius:6px;border:1px solid var(--line);background:var(--bg);color:inherit;font:inherit;font-size:12px;">
      </label>
      <div style="grid-column:1/-1;">
        <button type="submit" style="padding:7px 12px;border-radius:7px;border:1px solid var(--line);background:var(--bg);color:inherit;font:inherit;font-size:12px;cursor:pointer;">
          {{ $fa ? 'تطبیق کف مرجع' : 'Reconcile against reference floor' }}
        </button>
        <small style="display:block;margin-top:5px;color:var(--muted);font-size:10px;line-height:1.6;">
          {{ $fa ? 'طول STUD بر اساس LEP و طول MACHINE از زیر سر اندازه‌گیری می‌شود؛ کف طول بسته مرجع تأیید مهندسی نشده است.' : 'STUD length uses LEP; MACHINE length is under-head. The pack length floor is not engineering-verified.' }}
        </small>
      </div>
    </form>
  </section>

  {{-- S2: per-family pose tolerance rules (ADR-061 §5) — safe Blade: no "/" inside {{ }} and no in_array --}}
  <div style="margin-top:24px;padding:14px;border:1px solid var(--line);border-radius:10px;background:var(--card);">
    <h2 style="margin:0 0 4px;font-size:15px;">
      @if($lang === 'fa')
        تلرانس‌های پذیرش
      @else
        Acceptance tolerances
      @endif
      <span style="font-weight:400;font-size:11.5px;color:var(--muted);">pose-derived diagnostics</span>
    </h2>
    <p style="color:var(--muted);font-size:11.5px;margin:0 0 10px;line-height:1.6;">
      @if($lang === 'fa')
        هر ردیف یک خانوادهٔ تشخیص را پوشش می‌دهد (TWO_PORT: gap و انحراف محور؛ BRANCH_BETA: اختلاف β؛ BRANCH_STATION: overrun و فاصله تا محور؛ HOST_SURFACE: باقیماندهٔ شعاعی). بدون ردیف، تشخیص همان خانواده UNASSESSED می‌ماند (ADR-061 §5). هر ردیف باید مرجع منبع صریح (مثلاً B31.3 para 328.4.3) داشته باشد؛ پیش‌فرض سراسری ساخته نمی‌شود. پیشنهاد B31.3: Hi-Lo 1.6mm و lateral flange 1.5mm.
      @else
        Each row scopes one diagnostic family (TWO_PORT: gap plus axis; BRANCH_BETA: beta delta; BRANCH_STATION: overrun plus point to axis; HOST_SURFACE: radial residual). Without a row that family stays UNASSESSED (ADR-061 section 5). Every row must cite an explicit source (e.g. B31.3 para 328.4.3); no global default is invented. B31.3 suggestions: Hi-Lo 1.6mm, flange lateral 1.5mm.
      @endif
    </p>
    @if(!empty($poseToleranceRules) && count($poseToleranceRules) > 0)
      <table style="width:100%;font-size:12px;border-collapse:collapse;margin-bottom:10px;">
        <thead><tr style="color:var(--muted);text-align:start;"><th>Type</th><th>Tolerances</th><th>Source</th><th></th></tr></thead>
        <tbody>
        @foreach($poseToleranceRules as $rule)
          <tr style="border-top:1px solid var(--line);">
            <td class="mono"><bdi>{{ $rule->diagnostic_type }}</bdi></td>
            <td>
              @if($rule->max_gap_mm !== null) gap ≤ {{ $rule->max_gap_mm }}mm @endif
              @if($rule->max_axis_deviation_deg !== null) axis ≤ {{ $rule->max_axis_deviation_deg }}° @endif
              @if($rule->max_beta_delta_deg !== null) betaDelta ≤ {{ $rule->max_beta_delta_deg }}° @endif
              @if($rule->max_station_overrun_mm !== null) overrun ≤ {{ $rule->max_station_overrun_mm }}mm @endif
              @if($rule->max_point_to_axis_mm !== null) pt to axis ≤ {{ $rule->max_point_to_axis_mm }}mm @endif
              @if($rule->max_station_delta_mm !== null) stationDelta ≤ {{ $rule->max_station_delta_mm }}mm @endif
              @if($rule->max_radial_residual_mm !== null) radial ≤ {{ $rule->max_radial_residual_mm }}mm @endif
            </td>
            <td><small>{{ $rule->source_ref }} @if($rule->source_edition) <span style="color:var(--muted);">({{ $rule->source_edition }})</span> @endif</small></td>
            <td>
              @if($canMaintainModel)
              <form method="POST" action="/projects/{{ $project->code }}/piping/pose-tolerances/{{ $rule->diagnostic_type }}/delete?{{ http_build_query($q) }}" style="display:inline;">
                @csrf
                <input type="hidden" name="piping_line_id" value="{{ $line->id }}">
                <button type="submit" style="padding:3px 8px;border-radius:6px;border:1px solid var(--line);background:var(--bg);color:inherit;font-size:11px;cursor:pointer;">
                  @if($lang === 'fa') حذف @else Remove @endif
                </button>
              </form>
              @endif
            </td>
          </tr>
        @endforeach
        </tbody>
      </table>
    @else
      <p style="color:var(--muted);font-size:12px;margin:0 0 10px;">
        @if($lang === 'fa') هنوز تلرانسی ثبت نشده؛ همهٔ تشخیص‌ها UNASSESSED می‌مانند. @else No tolerances yet; all checks remain UNASSESSED. @endif
      </p>
    @endif
    @if($canMaintainModel)
    <details style="margin-top:8px;"><summary style="cursor:pointer;font-size:13px;">
      @if($lang === 'fa') ثبت یا به‌روزرسانی تلرانس @else Define or update tolerance @endif
    </summary>
      <form method="POST" action="/projects/{{ $project->code }}/piping/pose-tolerances?{{ http_build_query($q) }}" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:10px;align-items:end;margin-top:10px;">
        @csrf
        <input type="hidden" name="piping_line_id" value="{{ $line->id }}">
        <label style="font-size:12px;color:var(--muted);">Type
          <select name="diagnostic_type" required style="width:100%;margin-top:4px;padding:6px;border-radius:6px;border:1px solid var(--line);background:var(--bg);color:inherit;font:inherit;">
            <option value="TWO_PORT">TWO_PORT (gap plus axis)</option>
            <option value="BRANCH_BETA">BRANCH_BETA (beta delta)</option>
            <option value="BRANCH_STATION">BRANCH_STATION (station plus point to axis)</option>
            <option value="HOST_SURFACE">HOST_SURFACE (radial)</option>
            <option value="WALL_SURFACE">WALL_SURFACE (branch wall gap)</option>
          </select>
        </label>
        <label style="font-size:11px;color:var(--muted);">max_gap_mm <input name="max_gap_mm" type="number" step="0.001" min="0.001" placeholder="e.g. 1.6" style="width:100%;margin-top:4px;padding:6px;border-radius:6px;border:1px solid var(--line);background:var(--bg);color:inherit;font:inherit;"></label>
        <label style="font-size:11px;color:var(--muted);">max_axis_deviation_deg <input name="max_axis_deviation_deg" type="number" step="0.001" min="0.001" style="width:100%;margin-top:4px;padding:6px;border-radius:6px;border:1px solid var(--line);background:var(--bg);color:inherit;font:inherit;"></label>
        <label style="font-size:11px;color:var(--muted);">max_beta_delta_deg <input name="max_beta_delta_deg" type="number" step="0.001" min="0.001" style="width:100%;margin-top:4px;padding:6px;border-radius:6px;border:1px solid var(--line);background:var(--bg);color:inherit;font:inherit;"></label>
        <label style="font-size:11px;color:var(--muted);">max_station_overrun_mm <input name="max_station_overrun_mm" type="number" step="0.001" min="0.001" style="width:100%;margin-top:4px;padding:6px;border-radius:6px;border:1px solid var(--line);background:var(--bg);color:inherit;font:inherit;"></label>
        <label style="font-size:11px;color:var(--muted);">max_point_to_axis_mm <input name="max_point_to_axis_mm" type="number" step="0.001" min="0.001" placeholder="e.g. 1.5" style="width:100%;margin-top:4px;padding:6px;border-radius:6px;border:1px solid var(--line);background:var(--bg);color:inherit;font:inherit;"></label>
        <label style="font-size:11px;color:var(--muted);">max_station_delta_mm <input name="max_station_delta_mm" type="number" step="0.001" min="0.001" style="width:100%;margin-top:4px;padding:6px;border-radius:6px;border:1px solid var(--line);background:var(--bg);color:inherit;font:inherit;"></label>
        <label style="font-size:11px;color:var(--muted);">max_radial_residual_mm <input name="max_radial_residual_mm" type="number" step="0.001" min="0.001" style="width:100%;margin-top:4px;padding:6px;border-radius:6px;border:1px solid var(--line);background:var(--bg);color:inherit;font:inherit;"></label>
        <label style="font-size:12px;color:var(--muted);grid-column:span 2;">source_ref *
          <input name="source_ref" required maxlength="256" placeholder="e.g. ASME B31.3 para 328.4.3 (2022)" style="width:100%;margin-top:4px;padding:6px;border-radius:6px;border:1px solid var(--line);background:var(--bg);color:inherit;font:inherit;">
        </label>
        <label style="font-size:11px;color:var(--muted);">source_edition <input name="source_edition" maxlength="32" placeholder="2022" style="width:100%;margin-top:4px;padding:6px;border-radius:6px;border:1px solid var(--line);background:var(--bg);color:inherit;font:inherit;"></label>
        <label style="font-size:11px;color:var(--muted);grid-column:span 2;">notes <input name="notes" maxlength="4000" style="width:100%;margin-top:4px;padding:6px;border-radius:6px;border:1px solid var(--line);background:var(--bg);color:inherit;font:inherit;"></label>
        <div style="grid-column:1/-1;">
          <button type="submit" style="padding:6px 10px;border-radius:6px;border:1px solid var(--line);background:var(--card);color:inherit;font:inherit;font-size:12px;cursor:pointer;">
            @if($lang === 'fa') ذخیره تلرانس @else Save tolerance @endif
          </button>
          <small style="color:var(--muted);margin-inline-start:8px;">
            @if($lang === 'fa') حداقل یک تلرانس مقداردهی شود. @else At least one tolerance must be set. @endif
          </small>
        </div>
      </form>
    </details>
    @endif
  </div>


  {{-- ------------------------------------------------------- joints ----- --}}
  <h2 style="margin-top:28px;font-size:16px;">{{ $L('joints') }}
    <span style="font-weight:400;font-size:11.5px;color:var(--muted);margin-inline-start:10px;">
      {{-- Each metric is isolated WHOLE, number and label together. Isolating
           only the number leaves the "·" separator as a neutral character
           between a digit run and a word, and the bidi algorithm attaches it
           to the digits: "6 welds · 2 fitted · 28" rendered in Farsi as
           "۶ جوش ۲۰ مونتاژشده ۲۸۰". The numbers were right; the punctuation
           moved. --}}
      <bdi>{{ $num($metrics['welds']) }} {{ $L('jwelds') }}</bdi>
      <span style="color:var(--line);">|</span>
      <bdi>{{ $num($metrics['fitted']) }} {{ $L('jfitted') }}</bdi>
      <span style="color:var(--line);">|</span>
      <bdi>{{ $num(rtrim(rtrim(number_format($metrics['dia_inch'], 2, '.', ''), '0'), '.')) }} {{ $L('jdia') }}</bdi>
      @if(($metrics['branch_pad_welds'] ?? 0) > 0)
        <span style="color:var(--line);">|</span>
        <bdi>{{ $num($metrics['branch_pad_welds']) }} {{ $L('padWeldMetrics') }}</bdi>
      @endif
      @if(($metrics['branch_pad_welds_on_line_registered_elsewhere'] ?? 0) > 0)
        <span style="color:var(--line);">|</span>
        <bdi>{{ $num($metrics['branch_pad_welds_on_line_registered_elsewhere']) }} {{ $L('padPhysicalElsewhere') }}</bdi>
      @endif
    </span>
  </h2>
  <p style="color:var(--muted);font-size:11.5px;margin:4px 0 0;">{{ $L('jdianote') }}</p>
  <div style="display:flex;gap:10px;align-items:center;justify-content:space-between;flex-wrap:wrap;margin-top:8px;">
    <small style="color:var(--muted);max-width:760px;line-height:1.6;">{{ $L('snapshotHelp') }}</small>
    @if($canEditPose && $joints->isNotEmpty())
      <form method="POST" action="/projects/{{ $project->code }}/piping/{{ $line->id }}/model/geometry-snapshots?{{ http_build_query($q) }}">
        @csrf
        <button type="submit" style="padding:6px 10px;border-radius:6px;border:1px solid var(--line);background:var(--card);color:inherit;font:inherit;font-size:12px;cursor:pointer;">
          {{ $L('snapshotAction') }}
        </button>
      </form>
    @endif
  </div>

  <table data-tt style="margin-top:10px;">
    <thead>
      <tr>
        <th data-sort="number">{{ $L('jnum') }}</th>
        <th data-sort="text" data-facet>{{ $L('jtype') }}</th>
        <th>{{ $L('jbetween') }}</th>
        <th data-sort="text" data-facet>{{ $L('jstate') }}</th>
        <th data-sort="number">{{ $L('jdia') }}</th>
        <th>{{ $L('jointGeometry') }}</th>
      </tr>
    </thead>
    <tbody>
    @forelse($joints as $j)
      @php
        $dia = $diaInch($j);
        $cA = $j->portA?->component;
        $cB = $j->portB?->component;
        $physicalLine = $cA?->line ?? $cB?->line;
        $wallHeader = $j->branchHeaderComponent;
        $wallTarget = $j->branchWallComponent;
        $station = $j->branch_station_mm === null
            ? null
            : rtrim(rtrim(number_format((float) $j->branch_station_mm, 3, '.', ''), '0'), '.');
      @endphp
      <tr>
        <td class="mono">
          @if($j->displayNumber())
            <bdi>{{ $num($j->displayNumber()) }}</bdi>
          @else
            {{-- A flanged joint is NOT an unnumbered weld awaiting a number:
                 it will never have one. Showing a blank cell would put it on
                 somebody's chase-list forever. --}}
            <span style="color:var(--muted);font-size:11px;">{{ $L('junnum') }}</span>
          @endif
        </td>
        <td style="font-size:12px;"><bdi>{{ $j->joint_type }}</bdi>
          @if($j->compatibility_state !== 'VALID')
            <span style="display:inline-block;margin-inline-start:6px;padding:1px 7px;border-radius:999px;font-size:10.5px;
                         border:1px dashed #f59e0b;background:rgba(245,158,11,.12);color:#fcd34d;"
                  title="{{ implode(' · ', collect($j->compatibility_notes['reasons'] ?? [])->map(fn ($r) => __('epcc.joint.reason.'.$r['code'], $r['params']))->all()) }}">
              ⚠ {{ $j->compatibility_state }}
            </span>
          @endif
        </td>
        <td style="font-size:12px;">
          <bdi>{{ $cA ? $num($cA->sequence).' '.$cA->template_code : '?' }}</bdi>
          <span style="color:var(--muted);">↔</span>
          @if($cB)
            <bdi>{{ $num($cB->sequence).' '.$cB->template_code }}</bdi>
          @elseif($wallHeader)
            <bdi>{{ $num($wallHeader->sequence).' '.$wallHeader->template_code }}</bdi>
            <span style="color:var(--muted);">({{ $L('wall') }}@if($station !== null) · <bdi>{{ $L('station') }} {{ $num($station) }} mm</bdi>@endif @if($j->branch_longitudinal_angle_deg !== null) · <bdi>β {{ $num($j->branch_longitudinal_angle_deg) }}°</bdi>@endif)</span>
          @elseif($wallTarget)
            <bdi>{{ $num($wallTarget->sequence).' '.$wallTarget->template_code }}</bdi>
            <span style="color:var(--muted);">({{ $L('padFilletTo') }} {{ $j->branch_pad_side === 'HEADER' ? $L('padSideHeader') : $L('padSideBranch') }})</span>
          @else
            <bdi>?</bdi>
          @endif
          @if($physicalLine && $physicalLine->id !== $line->id)
            <small style="display:block;color:var(--muted);font-size:10px;">{{ $L('jointPhysicalLine') }}: <bdi>{{ $physicalLine->line_number }}</bdi></small>
          @endif
          @if($j->isBranchPadFillet() && $j->line && $j->line->id !== $physicalLine?->id)
            <small style="display:block;color:var(--muted);font-size:10px;">{{ $L('padOwner') }}: <bdi>{{ $j->line->line_number }}</bdi></small>
          @endif
        </td>
        <td style="font-size:12px;">
          <span style="display:inline-block;padding:1px 8px;border-radius:999px;font-size:11px;
                       border:1px {{ $j->isFitted() ? 'solid #15803d' : 'dashed var(--line)' }};
                       background:{{ $j->isFitted() ? 'rgba(21,128,61,.28)' : 'transparent' }};
                       color:{{ $j->isFitted() ? '#86efac' : 'var(--muted)' }};">
            {{ $j->isFitted() ? '●' : '○' }} <bdi>{{ $j->state }}</bdi>
          </span>
        </td>
        <td class="mono">
          @if($dia !== null)
            <bdi>{{ $num(rtrim(rtrim(number_format($dia, 2, '.', ''), '0'), '.')) }}</bdi>
          @else
            <span style="color:var(--muted);">—</span>
          @endif
        </td>
        <td style="min-width:230px;white-space:normal;font-size:11px;">
          @php $diagnostic = $jointGeometry[$j->id] ?? ['status' => 'UNRESOLVED', 'reason' => 'DIAGNOSTIC_NOT_AVAILABLE']; @endphp
          @if(($diagnostic['snapshot_state'] ?? null) === 'NOT_CAPTURED')
            <small style="display:block;color:var(--muted);">{{ $L('snapshotMissing') }}</small>
          @elseif(($diagnostic['snapshot_state'] ?? null) === 'CURRENT')
            <small style="display:block;color:var(--muted);">{{ $L('snapshotCurrent') }} <bdi>{{ $num($diagnostic['snapshot_revision']) }}</bdi></small>
          @endif
          @if(($diagnostic['snapshot_state'] ?? null) === 'STALE')
            <span style="color:#fca5a5;">{{ $L('snapshotStale') }}</span>
            <div class="mono" style="color:var(--muted);">{{ $diagnostic['reason'] }}</div>
          @elseif($diagnostic['status'] === 'PASS')
            <strong style="color:#86efac;">PASS</strong>
            <div>{{ $L('gap') }}: <bdi>{{ $formatMm($diagnostic['gap_mm']) }} mm</bdi> @if(isset($diagnostic['tolerance_max_gap_mm'])) · ≤ {{ $formatMm($diagnostic['tolerance_max_gap_mm']) }} mm @endif</div>
            <div>{{ $L('axisDeviation') }}: <bdi>{{ $formatMm($diagnostic['outward_axis_deviation_deg']) }}°</bdi> @if(isset($diagnostic['tolerance_max_axis_deviation_deg'])) · ≤ {{ $formatMm($diagnostic['tolerance_max_axis_deviation_deg']) }}° @endif</div>
            <small style="color:var(--muted);">Source: {{ $diagnostic['tolerance_source_ref'] ?? '—' }}</small>
          @elseif($diagnostic['status'] === 'FAIL')
            <strong style="color:#f87171;">FAIL</strong>
            <div>{{ $L('gap') }}: <bdi>{{ $formatMm($diagnostic['gap_mm']) }} mm</bdi> @if(isset($diagnostic['tolerance_max_gap_mm'])) · ≤ {{ $formatMm($diagnostic['tolerance_max_gap_mm']) }} mm @endif</div>
            <div>{{ $L('axisDeviation') }}: <bdi>{{ $formatMm($diagnostic['outward_axis_deviation_deg']) }}°</bdi> @if(isset($diagnostic['tolerance_max_axis_deviation_deg'])) · ≤ {{ $formatMm($diagnostic['tolerance_max_axis_deviation_deg']) }}° @endif</div>
            @if(!empty($diagnostic['tolerance_failed_dimensions']))
              <small style="color:#fca5a5;">Exceeded: {{ implode(', ', (array) $diagnostic['tolerance_failed_dimensions']) }}</small><br/>
            @endif
            <small style="color:var(--muted);">Source: {{ $diagnostic['tolerance_source_ref'] ?? '—' }}</small>
          @elseif($diagnostic['status'] === 'UNASSESSED')
            <strong style="color:#fcd34d;">{{ $L('unassessed') }}</strong>
            <div>{{ $L('gap') }}: <bdi>{{ $formatMm($diagnostic['gap_mm']) }} mm</bdi></div>
            <div>{{ $L('axisDeviation') }}: <bdi>{{ $formatMm($diagnostic['outward_axis_deviation_deg']) }}°</bdi></div>
            <small style="color:var(--muted);">{{ $L('unassessedHelp') }}</small>
          @elseif($diagnostic['status'] === 'STALE')
            <span style="color:#fca5a5;">{{ $L('checkStale') }}</span>
            <div class="mono" style="color:var(--muted);">{{ $diagnostic['reason'] }}</div>
          @else
            <span style="color:#fcd34d;">{{ $L('checkUnresolved') }}</span>
            <div class="mono" style="color:var(--muted);">{{ $diagnostic['reason'] }}</div>
          @endif
          @php $branchBetaGeometry = $diagnostic['branch_beta_geometry'] ?? null; @endphp
          @if(($diagnostic['snapshot_state'] ?? null) !== 'STALE' && is_array($branchBetaGeometry))
            <div style="margin-top:5px;padding-top:4px;border-top:1px solid var(--line);">
              <strong>{{ $L('branchBetaTitle') }}</strong>
              @if(($branchBetaGeometry['status'] ?? null) === 'PASS')
                <div style="color:#86efac;"><strong>PASS</strong>
                  {{ $L('geometryBeta') }}: <bdi>{{ $formatMm($branchBetaGeometry['beta_geometry_deg']) }}°</bdi>
                  · {{ $L('recordedBeta') }}: <bdi>{{ $branchBetaGeometry['beta_recorded_deg'] === null ? '—' : $formatMm($branchBetaGeometry['beta_recorded_deg']).'°' }}</bdi>
                  @if($branchBetaGeometry['delta_geometry_minus_recorded_deg'] !== null)
                    · {{ $L('betaDelta') }}: <bdi>{{ $formatMm($branchBetaGeometry['delta_geometry_minus_recorded_deg']) }}°</bdi> ≤ {{ $formatMm($branchBetaGeometry['tolerance_max_beta_delta_deg'] ?? null) }}°
                  @endif
                </div>
                <small style="color:var(--muted);">Source: {{ $branchBetaGeometry['tolerance_source_ref'] ?? '—' }}</small>
              @elseif(($branchBetaGeometry['status'] ?? null) === 'FAIL')
                <div style="color:#f87171;"><strong>FAIL</strong>
                  {{ $L('geometryBeta') }}: <bdi>{{ $formatMm($branchBetaGeometry['beta_geometry_deg']) }}°</bdi>
                  · {{ $L('recordedBeta') }}: <bdi>{{ $branchBetaGeometry['beta_recorded_deg'] === null ? '—' : $formatMm($branchBetaGeometry['beta_recorded_deg']).'°' }}</bdi>
                  @if($branchBetaGeometry['delta_geometry_minus_recorded_deg'] !== null)
                    · {{ $L('betaDelta') }}: <bdi>{{ $formatMm($branchBetaGeometry['delta_geometry_minus_recorded_deg']) }}°</bdi> &gt; {{ $formatMm($branchBetaGeometry['tolerance_max_beta_delta_deg'] ?? null) }}°
                  @endif
                </div>
                <small style="color:var(--muted);">Source: {{ $branchBetaGeometry['tolerance_source_ref'] ?? '—' }}</small>
              @elseif(($branchBetaGeometry['status'] ?? null) === 'UNASSESSED')
                <div>
                  {{ $L('geometryBeta') }}: <bdi>{{ $formatMm($branchBetaGeometry['beta_geometry_deg']) }}°</bdi>
                  · {{ $L('recordedBeta') }}: <bdi>{{ $branchBetaGeometry['beta_recorded_deg'] === null ? '—' : $formatMm($branchBetaGeometry['beta_recorded_deg']).'°' }}</bdi>
                  @if($branchBetaGeometry['delta_geometry_minus_recorded_deg'] !== null)
                    · {{ $L('betaDelta') }}: <bdi>{{ $formatMm($branchBetaGeometry['delta_geometry_minus_recorded_deg']) }}°</bdi>
                  @endif
                </div>
                <small style="color:var(--muted);">{{ $L('betaDiagnosticHelp') }}</small>
              @elseif(($branchBetaGeometry['status'] ?? null) === 'STALE')
                <div style="color:#fca5a5;">{{ $L('betaDiagnosticStale') }}</div>
                <div class="mono" style="color:var(--muted);">{{ $branchBetaGeometry['reason'] ?? 'BRANCH_BETA_GEOMETRY_STALE' }}</div>
              @else
                <div style="color:#fcd34d;">{{ $L('betaDiagnosticUnresolved') }}</div>
                <div class="mono" style="color:var(--muted);">{{ $branchBetaGeometry['reason'] ?? 'BRANCH_BETA_GEOMETRY_UNRESOLVED' }}</div>
              @endif
            </div>
          @endif
          @php $branchStationGeometry = $diagnostic['branch_station_geometry'] ?? null; @endphp
          @if(($diagnostic['snapshot_state'] ?? null) !== 'STALE' && is_array($branchStationGeometry))
            <div style="margin-top:5px;padding-top:4px;border-top:1px solid var(--line);">
              <strong>{{ $L('branchStationTitle') }}</strong>
              @if(($branchStationGeometry['status'] ?? null) === 'PASS' || ($branchStationGeometry['status'] ?? null) === 'FAIL')
                @php $sPass = ($branchStationGeometry['status'] ?? null) === 'PASS'; @endphp
                <div style="color:{{ $sPass ? '#86efac' : '#f87171' }};"><strong>{{ $branchStationGeometry['status'] }}</strong>
                  {{ $L('stationRecorded') }}: <bdi>{{ $branchStationGeometry['station_recorded_mm'] === null ? '—' : $formatMm($branchStationGeometry['station_recorded_mm']) }} mm</bdi>
                </div>
                <div>
                  {{ $L('headerPoseLength') }}: <bdi>{{ $formatMm($branchStationGeometry['header_length_from_pose_mm']) }} mm</bdi>
                  · {{ $L('perpendicularAxisDistance') }}: <bdi>{{ $formatMm($branchStationGeometry['perpendicular_distance_to_header_axis_mm']) }} mm</bdi> @if(isset($branchStationGeometry['tolerance_max_point_to_axis_mm'])) · ≤ {{ $formatMm($branchStationGeometry['tolerance_max_point_to_axis_mm']) }} mm @endif
                </div>
                <div>
                  {{ $L('recordedStationWithinPoseLength') }}: <bdi>{{ $branchStationGeometry['station_recorded_within_pose_length'] === null ? '—' : ($branchStationGeometry['station_recorded_within_pose_length'] ? $L('yes') : $L('no')) }}</bdi>
                  · {{ $L('recordedStationOverrun') }}: <bdi>{{ $branchStationGeometry['station_recorded_overrun_pose_length_mm'] === null ? '—' : $formatMm($branchStationGeometry['station_recorded_overrun_pose_length_mm']).' mm' }}</bdi> @if(isset($branchStationGeometry['tolerance_max_station_overrun_mm'])) · ≤ {{ $formatMm($branchStationGeometry['tolerance_max_station_overrun_mm']) }} mm @endif
                </div>
                <div>
                  {{ $L('projectionWithinSpan') }}: <bdi>{{ $branchStationGeometry['axial_projection_within_endpoint_span'] ? $L('yes') : $L('no') }}</bdi>
                  · {{ $L('projectionOverrunPort1') }}: <bdi>{{ $formatMm($branchStationGeometry['axial_overrun_beyond_port_1_mm']) }} mm</bdi>
                  · {{ $L('projectionOverrunPort2') }}: <bdi>{{ $formatMm($branchStationGeometry['axial_overrun_beyond_port_2_mm']) }} mm</bdi>
                </div>
                @if(!empty($branchStationGeometry['tolerance_failed_dimensions']))
                  <small style="color:#fca5a5;">Exceeded: {{ implode(', ', (array) $branchStationGeometry['tolerance_failed_dimensions']) }}</small><br/>
                @endif
                <small style="color:var(--muted);">Source: {{ $branchStationGeometry['tolerance_source_ref'] ?? '—' }}</small>
              @elseif(($branchStationGeometry['status'] ?? null) === 'UNASSESSED')
                <div>
                  {{ $L('stationRecorded') }}: <bdi>{{ $branchStationGeometry['station_recorded_mm'] === null ? '—' : $formatMm($branchStationGeometry['station_recorded_mm']) }} mm</bdi>
                </div>
                <div>
                  {{ $L('headerPoseLength') }}: <bdi>{{ $formatMm($branchStationGeometry['header_length_from_pose_mm']) }} mm</bdi>
                  · {{ $L('perpendicularAxisDistance') }}: <bdi>{{ $formatMm($branchStationGeometry['perpendicular_distance_to_header_axis_mm']) }} mm</bdi>
                  @if(isset($branchStationGeometry['perpendicular_distance_to_header_surface_mm'])) · to surface: <bdi>{{ $formatMm($branchStationGeometry['perpendicular_distance_to_header_surface_mm']) }} mm</bdi> @endif
                  @if(isset($branchStationGeometry['branch_wall_gap_to_header_surface_mm'])) · branch wall gap: <bdi>{{ $formatMm($branchStationGeometry['branch_wall_gap_to_header_surface_mm']) }} mm</bdi> @endif
                </div>
                <div>
                  {{ $L('recordedStationWithinPoseLength') }}: <bdi>{{ $branchStationGeometry['station_recorded_within_pose_length'] === null ? '—' : ($branchStationGeometry['station_recorded_within_pose_length'] ? $L('yes') : $L('no')) }}</bdi>
                  · {{ $L('recordedStationOverrun') }}: <bdi>{{ $branchStationGeometry['station_recorded_overrun_pose_length_mm'] === null ? '—' : $formatMm($branchStationGeometry['station_recorded_overrun_pose_length_mm']).' mm' }}</bdi>
                </div>
                <div>
                  {{ $L('projectionWithinSpan') }}: <bdi>{{ $branchStationGeometry['axial_projection_within_endpoint_span'] ? $L('yes') : $L('no') }}</bdi>
                  · {{ $L('projectionOverrunPort1') }}: <bdi>{{ $formatMm($branchStationGeometry['axial_overrun_beyond_port_1_mm']) }} mm</bdi>
                  · {{ $L('projectionOverrunPort2') }}: <bdi>{{ $formatMm($branchStationGeometry['axial_overrun_beyond_port_2_mm']) }} mm</bdi>
                </div>
                <div>
                  {{ $L('stationFromPort1') }}: <bdi>{{ $formatMm($branchStationGeometry['station_from_port_1_mm']) }} mm</bdi>
                  @if($branchStationGeometry['delta_from_port_1_mm'] !== null)
                    · {{ $L('stationDeltaFromPort1') }}: <bdi>{{ $formatMm($branchStationGeometry['delta_from_port_1_mm']) }} mm</bdi>
                  @endif
                </div>
                <div>
                  {{ $L('stationFromPort2') }}: <bdi>{{ $formatMm($branchStationGeometry['station_from_port_2_mm']) }} mm</bdi>
                  @if($branchStationGeometry['delta_from_port_2_mm'] !== null)
                    · {{ $L('stationDeltaFromPort2') }}: <bdi>{{ $formatMm($branchStationGeometry['delta_from_port_2_mm']) }} mm</bdi>
                  @endif
                </div>
                <small style="color:var(--muted);">{{ $L('stationDiagnosticHelp') }}</small>
              @elseif(($branchStationGeometry['status'] ?? null) === 'STALE')
                <div style="color:#fca5a5;">{{ $L('stationDiagnosticStale') }}</div>
                <div class="mono" style="color:var(--muted);">{{ $branchStationGeometry['reason'] ?? 'BRANCH_STATION_GEOMETRY_STALE' }}</div>
              @else
                <div style="color:#fcd34d;">{{ $L('stationDiagnosticUnresolved') }}</div>
                <div class="mono" style="color:var(--muted);">{{ $branchStationGeometry['reason'] ?? 'BRANCH_STATION_GEOMETRY_UNRESOLVED' }}</div>
              @endif
            </div>
          @endif
          @php $branchHostSurfaceGeometry = $diagnostic['branch_host_surface_geometry'] ?? null; @endphp
          @if(($diagnostic['snapshot_state'] ?? null) !== 'STALE' && is_array($branchHostSurfaceGeometry))
            <div style="margin-top:5px;padding-top:4px;border-top:1px solid var(--line);">
              <strong>{{ $L('hostSurfaceTitle') }}</strong>
              @if(($branchHostSurfaceGeometry['status'] ?? null) === 'PASS' || ($branchHostSurfaceGeometry['status'] ?? null) === 'FAIL')
                @php $hPass = ($branchHostSurfaceGeometry['status'] ?? null) === 'PASS'; @endphp
                <div style="color:{{ $hPass ? '#86efac' : '#f87171' }};"><strong>{{ $branchHostSurfaceGeometry['status'] }}</strong>
                  {{ $L('hostPipeOd') }}: <bdi>{{ $formatMm($branchHostSurfaceGeometry['host_pipe_outer_diameter_mm']) }} mm</bdi>
                  · {{ $L('rootPointRadialDistance') }}: <bdi>{{ $formatMm($branchHostSurfaceGeometry['root_port_radial_distance_to_axis_mm']) }} mm</bdi>
                  · {{ $L('rootSurfaceResidual') }}: <bdi>{{ $formatMm($branchHostSurfaceGeometry['root_port_signed_radial_residual_to_outer_surface_mm']) }} mm</bdi> @if(isset($branchHostSurfaceGeometry['tolerance_max_radial_residual_mm'])) · ≤ {{ $formatMm($branchHostSurfaceGeometry['tolerance_max_radial_residual_mm']) }} mm @endif
                  @if(isset($branchHostSurfaceGeometry['branch_pipe_outer_diameter_mm'])) · Branch OD: <bdi>{{ $formatMm($branchHostSurfaceGeometry['branch_pipe_outer_diameter_mm']) }} mm</bdi> @endif
                </div>
                @php $hostPipeSizeReference = $branchHostSurfaceGeometry['host_pipe_size_reference'] ?? null; @endphp
                @if(is_array($hostPipeSizeReference))
                  <small style="display:block;color:var(--muted);">
                    {{ $L('hostOdProvenance') }}: <bdi>{{ $hostPipeSizeReference['ref_id'] ?? '—' }}</bdi>
                    · {{ $L('referenceVersion') }} <bdi>{{ $hostPipeSizeReference['version'] ?? '—' }}</bdi>
                    · {{ $L('referenceSource') }} <bdi>{{ $hostPipeSizeReference['source'] ?? '—' }}</bdi>
                  </small>
                @endif
                <small style="color:var(--muted);">Source: {{ $branchHostSurfaceGeometry['tolerance_source_ref'] ?? '—' }}</small>
              @elseif(($branchHostSurfaceGeometry['status'] ?? null) === 'UNASSESSED')
                <div>
                  {{ $L('hostPipeOd') }}: <bdi>{{ $formatMm($branchHostSurfaceGeometry['host_pipe_outer_diameter_mm']) }} mm</bdi>
                  · {{ $L('rootPointRadialDistance') }}: <bdi>{{ $formatMm($branchHostSurfaceGeometry['root_port_radial_distance_to_axis_mm']) }} mm</bdi>
                  · {{ $L('rootSurfaceResidual') }}: <bdi>{{ $formatMm($branchHostSurfaceGeometry['root_port_signed_radial_residual_to_outer_surface_mm']) }} mm</bdi>
                  @if(isset($branchHostSurfaceGeometry['branch_pipe_outer_diameter_mm'])) · Branch OD: <bdi>{{ $formatMm($branchHostSurfaceGeometry['branch_pipe_outer_diameter_mm']) }} mm</bdi> @endif
                </div>
                @php $hostPipeSizeReference = $branchHostSurfaceGeometry['host_pipe_size_reference'] ?? null; @endphp
                @if(is_array($hostPipeSizeReference))
                  <small style="display:block;color:var(--muted);">
                    {{ $L('hostOdProvenance') }}: <bdi>{{ $hostPipeSizeReference['ref_id'] ?? '—' }}</bdi>
                    · {{ $L('referenceVersion') }} <bdi>{{ $hostPipeSizeReference['version'] ?? '—' }}</bdi>
                    · {{ $L('referenceSource') }} <bdi>{{ $hostPipeSizeReference['source'] ?? '—' }}</bdi>
                  </small>
                @endif
                <small style="color:var(--muted);">{{ $L('hostSurfaceHelp') }}</small>
              @elseif(($branchHostSurfaceGeometry['status'] ?? null) === 'STALE')
                <div style="color:#fca5a5;">{{ $L('stationDiagnosticStale') }}</div>
                <div class="mono" style="color:var(--muted);">{{ $branchHostSurfaceGeometry['reason'] ?? 'BRANCH_HOST_SURFACE_GEOMETRY_STALE' }}</div>
              @else
                <div style="color:#fcd34d;">{{ $L('stationDiagnosticUnresolved') }}</div>
                <div class="mono" style="color:var(--muted);">{{ $branchHostSurfaceGeometry['reason'] ?? 'BRANCH_HOST_SURFACE_GEOMETRY_UNRESOLVED' }}</div>
              @endif
            </div>
          @endif
          @php $branchWallSurfaceGeometry = $diagnostic['branch_wall_surface_geometry'] ?? null; @endphp
          @if(($diagnostic['snapshot_state'] ?? null) !== 'STALE' && is_array($branchWallSurfaceGeometry))
            <div style="margin-top:5px;padding-top:4px;border-top:1px solid var(--line);">
              <strong>Branch wall to header surface</strong>
              @if(($branchWallSurfaceGeometry['status'] ?? null) === 'PASS' || ($branchWallSurfaceGeometry['status'] ?? null) === 'FAIL')
                @php $wPass = ($branchWallSurfaceGeometry['status'] ?? null) === 'PASS'; @endphp
                <div style="color:{{ $wPass ? '#86efac' : '#f87171' }};"><strong>{{ $branchWallSurfaceGeometry['status'] }}</strong>
                  Host OD: <bdi>{{ $formatMm($branchWallSurfaceGeometry['host_pipe_outer_diameter_mm']) }} mm</bdi>
                  · Branch OD: <bdi>{{ $formatMm($branchWallSurfaceGeometry['branch_pipe_outer_diameter_mm']) }} mm</bdi>
                  · Wall gap to header: <bdi>{{ $formatMm($branchWallSurfaceGeometry['branch_wall_gap_to_header_outer_surface_mm']) }} mm</bdi> @if(isset($branchWallSurfaceGeometry['tolerance_max_radial_residual_mm'])) · ≤ {{ $formatMm($branchWallSurfaceGeometry['tolerance_max_radial_residual_mm']) }} mm @endif
                  @if(isset($branchWallSurfaceGeometry['effective_branch_radius_radial_mm'])) <small style="color:var(--muted);">(eff. Rb radial {{ $formatMm($branchWallSurfaceGeometry['effective_branch_radius_radial_mm']) }} mm @ beta {{ $branchWallSurfaceGeometry['beta_geometry_deg'] }}°)</small> @endif
                </div>
                @php $branchWallRef = $branchWallSurfaceGeometry['branch_pipe_size_reference'] ?? null; @endphp
                @if(is_array($branchWallRef))
                  <small style="display:block;color:var(--muted);">
                    Host: <bdi>{{ $branchWallSurfaceGeometry['host_pipe_size_reference']['ref_id'] ?? '—' }}</bdi> · Branch: <bdi>{{ $branchWallRef['ref_id'] ?? '—' }}</bdi>
                    · gap = rootResidual − Rb·sin(beta); negative = branch wall inside header OD
                  </small>
                @endif
                <small style="color:var(--muted);">Source: {{ $branchWallSurfaceGeometry['tolerance_source_ref'] ?? '—' }}</small>
              @elseif(($branchWallSurfaceGeometry['status'] ?? null) === 'UNASSESSED')
                <div>
                  Host OD: <bdi>{{ $formatMm($branchWallSurfaceGeometry['host_pipe_outer_diameter_mm']) }} mm</bdi>
                  · Branch OD: <bdi>{{ $formatMm($branchWallSurfaceGeometry['branch_pipe_outer_diameter_mm']) }} mm</bdi>
                  · Wall gap to header: <bdi>{{ $formatMm($branchWallSurfaceGeometry['branch_wall_gap_to_header_outer_surface_mm']) }} mm</bdi>
                  @if(isset($branchWallSurfaceGeometry['effective_branch_radius_radial_mm'])) <small style="color:var(--muted);">(eff. Rb radial {{ $formatMm($branchWallSurfaceGeometry['effective_branch_radius_radial_mm']) }} mm @ beta {{ $branchWallSurfaceGeometry['beta_geometry_deg'] }}°)</small> @endif
                </div>
                @php $branchWallRef = $branchWallSurfaceGeometry['branch_pipe_size_reference'] ?? null; @endphp
                @if(is_array($branchWallRef))
                  <small style="display:block;color:var(--muted);">
                    Host: <bdi>{{ $branchWallSurfaceGeometry['host_pipe_size_reference']['ref_id'] ?? '—' }}</bdi> · Branch: <bdi>{{ $branchWallRef['ref_id'] ?? '—' }}</bdi>
                    · gap = rootResidual − Rb·sin(beta); negative = branch wall inside header OD
                  </small>
                @endif
                <small style="color:var(--muted);">Branch wall gap is true surface-to-surface (header OD via pipe-sizes, branch OD via pipe-sizes, beta-corrected). No PASS/FAIL until wall acceptance rule defined.</small>
              @elseif(($branchWallSurfaceGeometry['status'] ?? null) === 'STALE')
                <div style="color:#fca5a5;">{{ $L('stationDiagnosticStale') }}</div>
                <div class="mono" style="color:var(--muted);">{{ $branchWallSurfaceGeometry['reason'] ?? 'BRANCH_WALL_SURFACE_STALE' }}</div>
              @else
                <div style="color:#fcd34d;">{{ $L('stationDiagnosticUnresolved') }}</div>
                <div class="mono" style="color:var(--muted);">{{ $branchWallSurfaceGeometry['reason'] ?? 'BRANCH_WALL_SURFACE_UNRESOLVED' }}</div>
              @endif
            </div>
          @endif
        </td>
      </tr>
    @empty
      <tr><td colspan="6" style="color:var(--muted);">{{ $L('jnone') }}</td></tr>
    @endforelse
    </tbody>
  </table>

  {{-- ------------------------------------------------ add standalone ---- --}}
  @if($editable)
  <div style="margin-top:22px;border:1px solid var(--line);border-radius:10px;background:var(--card);padding:14px;">
    <h2 style="margin:0 0 4px;font-size:15px;">{{ $L('add') }}</h2>
    <p style="color:var(--muted);font-size:12px;margin:0 0 12px;line-height:1.7;">{{ $L('portsnote') }}</p>

    <form id="component-place-form" method="POST" action="/projects/{{ $project->code }}/piping/{{ $line->id }}/model?{{ http_build_query($q) }}"
          style="display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:10px;align-items:end;">
      @csrf

      <label style="font-size:12px;color:var(--muted);">
        {{ $L('type') }}
        <select name="template_code" required
                style="width:100%;margin-top:4px;padding:6px;border-radius:6px;border:1px solid var(--line);background:var(--bg);color:inherit;font:inherit;">
          @foreach($templates as $tpl)
            <option value="{{ $tpl['code'] }}" @selected(old('template_code') === $tpl['code'])>
              {{ $tpl['name'][$lang] ?? $tpl['name']['en'] }} — {{ $num($tpl['ports']) }} {{ $L('ports') }}
            </option>
          @endforeach
        </select>
      </label>

      <label data-fitting-spec-field style="font-size:12px;color:var(--muted);">
        {{ $L('elbowStandard') }}
        <select name="fitting_standard"
                style="width:100%;margin-top:4px;padding:6px;border-radius:6px;border:1px solid var(--line);background:var(--bg);color:inherit;font:inherit;">
          <option value="">—</option>
          <option value="B16.9" @selected(old('fitting_standard') === 'B16.9')>ASME B16.9-2018 · BW LR</option>
          <option value="B16.11" @selected(old('fitting_standard') === 'B16.11')>ASME B16.11-2021 · forged</option>
        </select>
        <small style="display:block;margin-top:3px;line-height:1.5;">{{ $L('elbowStandardHelp') }}</small>
      </label>

      <label data-fitting-spec-field style="font-size:12px;color:var(--muted);">
        {{ $L('elbowQualifier') }}
        <select name="fitting_qualifier"
                style="width:100%;margin-top:4px;padding:6px;border-radius:6px;border:1px solid var(--line);background:var(--bg);color:inherit;font:inherit;">
          <option value="">—</option>
          <optgroup label="B16.9 · BW long radius">
            <option value="90LR" @selected(old('fitting_qualifier') === '90LR')>90° LR</option>
            <option value="45LR" @selected(old('fitting_qualifier') === '45LR')>45° LR</option>
          </optgroup>
          <optgroup label="B16.11 · angle only">
            <option value="90" @selected(old('fitting_qualifier') === '90')>90°</option>
            <option value="45" @selected(old('fitting_qualifier') === '45')>45°</option>
          </optgroup>
        </select>
        <small style="display:block;margin-top:3px;line-height:1.5;">{{ $L('elbowQualifierHelp') }}</small>
      </label>

      <label data-fitting-spec-field style="font-size:12px;color:var(--muted);">
        {{ $L('elbowClass') }}
        <select name="fitting_class_designation"
                style="width:100%;margin-top:4px;padding:6px;border-radius:6px;border:1px solid var(--line);background:var(--bg);color:inherit;font:inherit;">
          <option value="">—</option>
          @foreach([2000, 3000, 6000, 9000] as $classDesignation)
            <option value="{{ $classDesignation }}" @selected((string) old('fitting_class_designation') === (string) $classDesignation)>{{ $classDesignation }}</option>
          @endforeach
        </select>
        <small style="display:block;margin-top:3px;line-height:1.5;">{{ $L('elbowClassHelp') }}</small>
      </label>

      <label data-fitting-spec-field style="font-size:12px;color:var(--muted);">
        {{ $L('elbowEndType') }}
        <select name="fitting_end_type"
                style="width:100%;margin-top:4px;padding:6px;border-radius:6px;border:1px solid var(--line);background:var(--bg);color:inherit;font:inherit;">
          <option value="">—</option>
          <option value="BW" @selected(old('fitting_end_type') === 'BW')>BW</option>
          <option value="SW" @selected(old('fitting_end_type') === 'SW')>SW</option>
          <option value="SC" @selected(old('fitting_end_type') === 'SC')>SC · threaded</option>
        </select>
        <small style="display:block;margin-top:3px;line-height:1.5;">{{ $L('elbowEndTypeHelp') }}</small>
      </label>

      <div data-bolting-fields hidden style="grid-column:1/-1;padding:10px;border:1px solid var(--line);border-radius:8px;background:rgba(15,23,42,.25);">
        <strong style="font-size:12px;">{{ $fa ? 'مشخصات پیچ و مهره' : 'Bolting specification' }}</strong>
        <p style="color:var(--muted);font-size:10px;line-height:1.6;margin:4px 0 8px;">
          {{ $fa ? 'برای B16.47 سری A یا B را صریح انتخاب کنید. طول مرجع فقط کف غربالگریِ تأییدنشده است. هندسه مهره نمادین می‌ماند تا ابعاد استاندارد مهره منبع‌دهی شود.' : 'For B16.47, explicitly select Series A or B. Reference lengths are unverified screening floors only. Nut geometry remains symbolic until sourced nut-standard dimensions are added.' }}
        </p>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(145px,1fr));gap:9px;align-items:end;">
          <label data-bolting-field="ANY" style="font-size:11px;color:var(--muted);">
            {{ $fa ? 'استاندارد پیچ' : 'Bolting standard' }}
            <select name="standard_code" style="width:100%;margin-top:3px;padding:6px;border-radius:6px;border:1px solid var(--line);background:var(--bg);color:inherit;font:inherit;font-size:12px;">
              <option value="">{{ $fa ? 'انتخاب خودکار فقط برای NPS ≤ 24' : 'Auto only for NPS ≤ 24' }}</option>
              <option value="B16.5" @selected(old('standard_code') === 'B16.5')>ASME B16.5</option>
              <option value="B16.47" @selected(old('standard_code') === 'B16.47')>ASME B16.47</option>
            </select>
          </label>
          <label data-series-field data-bolting-field="ANY" style="font-size:11px;color:var(--muted);">
            {{ $fa ? 'سری B16.47 (الزامی)' : 'B16.47 series (required)' }}
            <select name="series" style="width:100%;margin-top:3px;padding:6px;border-radius:6px;border:1px solid var(--line);background:var(--bg);color:inherit;font:inherit;font-size:12px;">
              <option value="">—</option>
              <option value="A" @selected(old('series') === 'A')>Series A</option>
              <option value="B" @selected(old('series') === 'B')>Series B</option>
            </select>
          </label>
          <label data-bolting-field="ANY" style="font-size:11px;color:var(--muted);">
            {{ $fa ? 'کلاس فشار' : 'Pressure class' }}
            <select name="pressure_class" style="width:100%;margin-top:3px;padding:6px;border-radius:6px;border:1px solid var(--line);background:var(--bg);color:inherit;font:inherit;font-size:12px;">
              <option value="">—</option>
              @foreach([75,150,300,400,600,900,1500,2500] as $pressureClass)
                <option value="{{ $pressureClass }}" @selected((string) old('pressure_class') === (string) $pressureClass)>{{ $pressureClass }}#</option>
              @endforeach
            </select>
          </label>
          <label data-bolting-field="BOLT" style="font-size:11px;color:var(--muted);">
            {{ $fa ? 'سبک پیچ' : 'Fastener style' }}
            <select name="fastener_style" style="width:100%;margin-top:3px;padding:6px;border-radius:6px;border:1px solid var(--line);background:var(--bg);color:inherit;font:inherit;font-size:12px;">
              <option value="STUD" @selected(old('fastener_style', 'STUD') === 'STUD')>STUD · 2 nuts / bolt</option>
              <option value="MACHINE" @selected(old('fastener_style') === 'MACHINE')>MACHINE · 1 nut / bolt</option>
            </select>
          </label>
          <label data-bolting-field="NUT" style="font-size:11px;color:var(--muted);">
            {{ $fa ? 'سبک پیچِ جفت‌شده با مهره' : 'Paired bolt style for nuts' }}
            <select name="bolt_style_for_nuts" style="width:100%;margin-top:3px;padding:6px;border-radius:6px;border:1px solid var(--line);background:var(--bg);color:inherit;font:inherit;font-size:12px;">
              <option value="">{{ $fa ? 'الزامی برای محاسبه تعداد' : 'Required for quantity floor' }}</option>
              <option value="STUD" @selected(old('bolt_style_for_nuts') === 'STUD')>STUD · 2 nuts / bolt</option>
              <option value="MACHINE" @selected(old('bolt_style_for_nuts') === 'MACHINE')>MACHINE · 1 nut / bolt</option>
            </select>
          </label>
          <label data-bolting-field="ANY" style="font-size:11px;color:var(--muted);">
            {{ $fa ? 'رویه اتصال فلنج' : 'Flange facing' }}
            <select name="fastener_facing" style="width:100%;margin-top:3px;padding:6px;border-radius:6px;border:1px solid var(--line);background:var(--bg);color:inherit;font:inherit;font-size:12px;">
              <option value="RF" @selected(old('fastener_facing', 'RF') === 'RF')>RF</option>
              <option value="RJ" @selected(old('fastener_facing') === 'RJ')>RJ / RTJ</option>
              <option value="MFM" @selected(old('fastener_facing') === 'MFM')>MFM</option>
              <option value="TG" @selected(old('fastener_facing') === 'TG')>TG</option>
            </select>
          </label>
        </div>
      </div>

      <label style="font-size:12px;color:var(--muted);">
        {{ $L('size') }}
        <select name="nominal_size"
                style="width:100%;margin-top:4px;padding:6px;border-radius:6px;border:1px solid var(--line);background:var(--bg);color:inherit;font:inherit;">
          @foreach($sizes as $s)
            <option value="{{ $s }}" @selected(old('nominal_size', $line->nominal_size) === $s)>{{ $inch($s) }}</option>
          @endforeach
        </select>
      </label>

      <label style="font-size:12px;color:var(--muted);">
        {{ $L('branch') }}
        <select name="branch_size"
                style="width:100%;margin-top:4px;padding:6px;border-radius:6px;border:1px solid var(--line);background:var(--bg);color:inherit;font:inherit;">
          <option value="">—</option>
          @foreach($sizes as $s)
            <option value="{{ $s }}" @selected(old('branch_size') === $s)>{{ $inch($s) }}</option>
          @endforeach
        </select>
      </label>

      <label style="font-size:12px;color:var(--muted);">
        {{ $L('small') }}
        <select name="small_size"
                style="width:100%;margin-top:4px;padding:6px;border-radius:6px;border:1px solid var(--line);background:var(--bg);color:inherit;font:inherit;">
          <option value="">—</option>
          @foreach($sizes as $s)
            <option value="{{ $s }}" @selected(old('small_size') === $s)>{{ $inch($s) }}</option>
          @endforeach
        </select>
      </label>

      <label style="font-size:12px;color:var(--muted);">
        {{ $L('lenmm') }}
        <input type="number" step="any" min="0" name="length_mm" value="{{ old('length_mm') }}"
               style="width:100%;margin-top:4px;padding:6px;border-radius:6px;border:1px solid var(--line);background:var(--bg);color:inherit;font:inherit;">
        <small style="display:block;margin-top:3px;line-height:1.5;">{{ $L('lengthGeometryHelp') }}</small>
      </label>

      <button type="submit"
              style="padding:7px 14px;border-radius:8px;border:1px solid var(--line);background:var(--bg);color:inherit;font:inherit;cursor:pointer;">
        {{ $L('addbtn') }}
      </button>
    </form>
  </div>
  @endif

  <script>
  (() => {
    const form = document.getElementById('component-place-form');
    if (!form) return;
    const template = form.querySelector('[name="template_code"]');
    const boltingPanel = form.querySelector('[data-bolting-fields]');
    const fittingLabels = form.querySelectorAll('[data-fitting-spec-field]');
    const standard = form.querySelector('[name="standard_code"]');
    const seriesLabel = form.querySelector('[data-series-field]');
    const update = () => {
      const isBolting = ['BOLT', 'NUT'].includes(template?.value);
      if (boltingPanel) boltingPanel.hidden = !isBolting;
      fittingLabels.forEach((label) => {
        label.hidden = isBolting;
        label.querySelectorAll('input,select,textarea').forEach((control) => { control.disabled = isBolting; });
      });
      if (boltingPanel) {
        boltingPanel.querySelectorAll('input,select,textarea').forEach((control) => { control.disabled = !isBolting; });
        boltingPanel.querySelectorAll('[data-bolting-field]').forEach((label) => {
          const requiredTemplate = label.dataset.boltingField;
          const visible = isBolting && (requiredTemplate === 'ANY' || requiredTemplate === template.value);
          label.hidden = !visible;
          label.querySelectorAll('input,select,textarea').forEach((control) => { control.disabled = !visible; });
        });
      }
      const seriesVisible = isBolting && standard?.value === 'B16.47';
      if (seriesLabel) {
        seriesLabel.hidden = !seriesVisible;
        seriesLabel.querySelectorAll('input,select').forEach((control) => { control.disabled = !seriesVisible; });
      }
    };
    template?.addEventListener('change', update);
    standard?.addEventListener('change', update);
    update();
  })();
  </script>

  <div class="foot">
    {{ $fa
        ? 'تعداد و نقش پورت‌ها از تمپلیت قطعه می‌آید، نه از ورودی کاربر؛ سایز هنگام اتصال از پورت والد به ارث می‌رسد. به همین دلیل «لولهٔ ۶ اینچ روی انشعاب ۲ اینچ» اصلاً قابل بیان نیست.'
        : 'Port count and roles come from the component template, not from user input; size is inherited from the parent port on attachment. That is why "6\" pipe onto a 2\" branch" is not expressible at all.' }}
  </div>
</div>
</div>
</body>
</html>
