<?php
final class AiModule
{
    public static function handle(string $action): void
    {
        Tenant::requirePermission('ai.use');
        if($action==='ai_queue_chat'){
            $refs=AiPageContext::decodeRefs((string)($_POST['context_refs_json']??''));
            $id=AiRepository::queueChat((string)($_POST['prompt']??''),(int)($_POST['company_id']??0)?:null,(int)($_POST['conversation_id']??0)?:null,$refs,(string)($_POST['engine']??''),(string)($_POST['model']??''));
            flash('درخواست به صف موتور AI اضافه شد.');redirect('index.php?page=ai&job_id='.$id);
        }
        if($action==='ai_approve_proposal'){
            $result=AiRepository::approveProposal((int)($_POST['proposal_id']??0));flash('عملیات تایید و اجرا شد: '.(string)($result['document_no']??$result['voucher_no']??$result['id']??''));redirect('index.php?page=ai');
        }
        if($action==='ai_reject_proposal'){
            AiRepository::rejectProposal((int)($_POST['proposal_id']??0));flash('پیشنهاد ایجنت رد شد.','warn');redirect('index.php?page=ai');
        }
        if($action==='ai_save_engine_settings'){
            AiEnginePreferences::save((string)($_POST['engine']??''),(string)($_POST['model']??''));
            flash('موتور و مدل پیش‌فرض محیط کاری ذخیره شد.');redirect('index.php?page=ai&section=engine');
        }
        if($action==='ai_save_provider_qualification'){
            Tenant::requirePermission('ai.workers.manage');
            $raw=(string)($_POST['qualification_json']??'');
            $decoded=json_decode($raw,true);
            if(!is_array($decoded)){flash('گزارش احراز مدل نامعتبر است.','warn');redirect('index.php?page=ai&section=engine');}
            AiProviderQualification::saveReport($decoded);
            flash('گزارش کشف/احراز ارائه‌دهنده ذخیره شد.');redirect('index.php?page=ai&section=engine');
        }
        if($action==='ai_create_worker_token'){
            Tenant::requirePermission('ai.workers.manage');$wt=(string)($_POST['worker_type']??'ollama');$caps=match($wt){'gemini'=>['llm.gemini'],'grok'=>['llm.grok'],'cursor'=>['llm.cursor'],'gemini_cursor'=>['llm.gemini','llm.cursor'],'gemini_grok'=>['llm.gemini','llm.grok'],'cloud_all'=>['llm.gemini','llm.cursor','llm.grok'],default=>['llm','rag','forecast']};$token=AiRepository::createWorkerToken((string)($_POST['label']??'Local AI Worker'),$caps);$_SESSION['ai_new_worker_token']=$token;flash('توکن Worker ساخته شد؛ فقط همین یک‌بار متن کامل آن نمایش داده می‌شود.');redirect('index.php?page=ai&section=workers');
        }
        if($action==='ai_revoke_worker_token'){
            Tenant::requirePermission('ai.workers.manage');AiRepository::revokeWorkerToken((int)($_POST['token_id']??0));flash('دسترسی توکن Worker لغو شد.','warn');redirect('index.php?page=ai&section=workers');
        }
        if($action==='ai_dismiss_suggestion'){
            pdo()->prepare("UPDATE ai_suggestions SET status='dismissed',acted_at=NOW() WHERE id=? AND workspace_id=?")->execute([(int)($_POST['suggestion_id']??0),Tenant::id()]);redirect('index.php?page=ai&section=suggestions');
        }
    }

    public static function render(): void
    {
        Tenant::requirePermission('ai.use');$section=(string)($_GET['section']??'assistant');if(!in_array($section,['assistant','suggestions','workers','engine'],true))$section='assistant';
        render_header('دستیار هوشمند حسابداری','کنترل‌پلین AI؛ پردازش روی Workerهای محلی و عملیات مالی با تایید انسانی.');
        echo '<nav class="acc-tabs ai-tabs"><a class="'.($section==='assistant'?'active':'').'" href="index.php?page=ai">ایجنت</a><a class="'.($section==='suggestions'?'active':'').'" href="index.php?page=ai&section=suggestions">پیشنهادهای هوشمند</a>';
        if(Tenant::can('ai.workers.manage'))echo '<a class="'.($section==='workers'?'active':'').'" href="index.php?page=ai&section=workers">Workerها</a><a class="'.($section==='engine'?'active':'').'" href="index.php?page=ai&section=engine">تنظیمات موتور AI</a>';echo '</nav>';
        match($section){'engine'=>self::engineSettings(),'workers'=>self::workers(),'suggestions'=>self::suggestions(),default=>self::assistant()};render_footer();
    }

    private static function assistant(): void
    {
        $companies=AccountingRepository::companies();$current=AccountingRepository::companyId();
        $contextRefs=AiPageContext::queryRefs();$pageContext=[];$contextError='';
        if($contextRefs){
            try{$pageContext=AiPageContext::resolve(Tenant::id(),$current,$contextRefs);}
            catch(Throwable $e){$contextError=$e->getMessage();$contextRefs=[];}
        }
        echo '<section class="card ai-hero"><div><span class="ai-kicker">Agent Control Plane</span><h2>به نرم‌افزار دستور بده، نه به منوها</h2><p>مثال: «برای مشتری فلانی از این سه کالا فاکتور پیش‌نویس بساز» یا «تراز آزمایشی را بررسی کن و مغایرت‌های مهم را بگو».</p></div><div class="ai-safety">عملیات نوشتنی → Proposal → تایید انسانی → اجرا</div></section>';
        if($contextError!=='')echo '<div class="alert danger">'.h($contextError).' زمینه صفحه به Job متصل نشد.</div>';
        $contextHidden='';$contextChip='';$companyControl='';
        if($pageContext){
            $contextHidden='<input type="hidden" name="context_refs_json" value="'.h(json_encode($contextRefs,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES)).'">';
            $entity=(array)($pageContext['entities'][0]??[]);
            $contextChip='<span class="badge">زمینه صفحه: '.h((string)($entity['code']??'')).' • '.h((string)($entity['label']??'')).'</span><a class="btn tiny" href="index.php?page=crm&company_id='.(int)$current.'&party_id='.(int)($entity['id']??0).'">بازگشت به مشتری</a><a class="btn tiny" href="index.php?page=ai&company_id='.(int)$current.'">حذف زمینه</a>';
            $companyControl='<input type="hidden" name="company_id" value="'.(int)$current.'"><span class="muted">شرکت: '.h((string)($pageContext['company_name']??'')).'</span>';
        }else{
            $companyControl='<label>شرکت<select name="company_id">';
            foreach($companies as $c)$companyControl.='<option value="'.(int)$c['id'].'" '.((int)$c['id']===$current?'selected':'').'>'.h($c['name']).'</option>';
            $companyControl.='</select></label>';
        }
        $aiChoice=AiEnginePreferences::current();$aiModelList=AiEnginePreferences::models();
        $engineFields='<label>موتور هوش مصنوعی<select name="engine" data-ai-engine>';
        $engineLabels=['ollama'=>'Ollama محلی','gemini'=>'Gemini API','grok'=>'Grok (x.ai)','cursor'=>'Cursor Cloud'];
        foreach($engineLabels as $k=>$label){if(!isset($aiModelList[$k]))continue;$engineFields.='<option value="'.h($k).'"'.($aiChoice['provider']===$k?' selected':'').'>'.h($label).'</option>';}
        $engineFields.='</select></label><label>مدل<select name="model" data-ai-model>';
        foreach($aiModelList as $providerKey=>$modelNames)foreach($modelNames as $modelName)$engineFields.='<option data-engine="'.h($providerKey).'" value="'.h($modelName).'"'.($aiChoice['model']===$modelName?' selected':'').'>'.h($modelName).'</option>';
        $engineFields.='</select></label>';
        $plane=AiEnginePreferences::engineMode();$planeHint=$plane==='host_api'?'پردازش LLM روی هاست (API) انجام می‌شود؛ Ollama روی cPanel در دسترس نیست.':'پردازش LLM/RAG ترجیحاً روی Worker جداگانه انجام می‌شود.';
        echo '<section class="card"><form method="post" class="ai-chat-form">'.csrf_field().'<input type="hidden" name="action" value="ai_queue_chat">'.$contextHidden.'<div class="ai-chat-context">'.$companyControl.$contextChip.$engineFields.'<span class="muted">'.h($planeHint).' • mode: <code>'.h($plane).'</code></span></div><textarea name="prompt" rows="4" required placeholder="'.($pageContext?'مثلاً: وضعیت 360 این مشتری را بده.':'مثلاً: آخرین خرید و فروش شرکت را تحلیل کن و اگر لازم است پیش‌نویس اقدام پیشنهاد بده...').'"></textarea><button class="btn primary">ارسال به ایجنت</button></form></section>';
        echo '<script src="assets/ai-engine-selector.js?v=1" defer></script>';
        $jobs=AiRepository::userJobs(25);$liveJobs=array_values(array_filter($jobs,fn($x)=>in_array((string)$x['status'],['queued','leased','running'],true)));
        if($liveJobs){
            echo '<section class="card" id="ai-live-panel"><div class="section-title"><div><h2>گزارش زنده موتور AI</h2><p class="muted">بدون رفرش صفحه؛ اتصال زنده SSE و در صورت محدودیت هاست، Polling سبک خودکار.</p></div><span class="badge" data-ai-transport>در حال اتصال…</span></div>';
            foreach($liveJobs as $lj){
                $meta=json_decode((string)($lj['result_json']??''),true);if(!is_array($meta))$meta=[];$live=(array)($meta['live']??[]);$trace=(array)($live['trace']??[]);$details=(array)($live['details']??[]);$jid=(int)$lj['id'];
                echo '<article class="ai-suggestion" data-ai-live-job="'.$jid.'"><div style="width:100%"><b>Job #'.$jid.' — <span data-ai-live-status>'.h(self::statusText((string)$lj['status'])).'</span></b>';
                echo '<p data-ai-live-message>'.h((string)($live['message']??'در انتظار گزارش Worker...')).'</p><small>مرحله: <code data-ai-live-stage>'.h((string)($live['stage']??$lj['status'])).'</code> • Worker: <span data-ai-live-worker>'.h((string)($lj['worker_name']??'در انتظار تخصیص')).'</span> • <span data-ai-live-elapsed>'.(isset($details['elapsed_seconds'])?'زمان: '.h((string)$details['elapsed_seconds']).'s':'').'</span></small>';
                echo '<div class="muted" data-ai-live-metrics style="margin-top:6px"></div><details '.($trace?'':'hidden').' data-ai-live-trace-box><summary>ردپای اجرای اخیر</summary><ol style="margin:10px 18px" data-ai-live-trace>';
                foreach($trace as $ev)echo '<li><code>'.h((string)($ev['stage']??'')).'</code> — '.h((string)($ev['message']??'')).'</li>';
                echo '</ol></details></div></article>';
            }
            echo '</section>';
        }
        echo '<section class="ai-thread">';
        if(!$jobs)echo '<article class="card acc-empty"><h3>هنوز درخواستی برای ایجنت ثبت نشده است.</h3><p>بعد از اجرای Worker محلی، درخواست‌های این صفحه به یکی از سیستم‌های شما Lease می‌شوند.</p></article>';
        foreach($jobs as $j){$jid=(int)$j['id'];$proposals=AiRepository::proposalsForJob($jid);echo '<article class="card ai-message" data-ai-job="'.$jid.'"><div class="ai-message-head"><div><b>'.h($j['company_name']??'بدون شرکت').'</b><small data-ai-job-status>#'.$jid.' • '.h($j['status']).($j['worker_name']?' • '.h($j['worker_name']):'').'</small></div><time>'.h($j['created_at']).'</time></div><div class="ai-user-prompt">'.nl2br(h($j['prompt'])).'</div><div data-ai-result="'.$jid.'">';
            if($j['result_text'])echo '<div class="ai-answer"><strong>پاسخ ایجنت</strong><div>'.nl2br(h($j['result_text'])).'</div>'.self::metricsHtml($j).'</div>';elseif($j['error_text'])echo '<div class="alert danger">'.nl2br(h($j['error_text'])).'</div>';else echo '<div class="ai-pending">'.self::statusText((string)$j['status']).'</div>';
            echo '</div>';foreach($proposals as $p)self::proposalCard($p);echo '</article>';
        }
        echo '</section>';if($liveJobs)echo '<script src="assets/ai-live.js?v=10.4.0"></script>';
    }

    private static function metricsHtml(array $job): string
    {
        $meta=json_decode((string)($job['result_json']??''),true);
        if(!is_array($meta))return'';

        $m=array_replace(AiRepository::safeModelMetrics($meta['attempted_metrics']??[]),AiRepository::safeModelMetrics($meta['metrics']??[]));
        $parts=[];

        $mode=(string)($meta['mode']??'');
        $modeLabels=[
            'deterministic_financial_report'=>'گزارش سریع قطعی',
            'deep_financial_analysis'=>'تحلیل عمیق محلی',
            'deep_financial_analysis_fallback'=>'گزارش قطعی؛ تحلیل عمیق تکمیل نشد',
            'tool_agent'=>'ایجنت ابزارمحور',
            'fast_read_analysis'=>'تحلیل سریع',
            'grounded_multi_read'=>'خواندن چندبخشی Grounded',
            'accounting_workflow_read'=>'Workflow حسابداری Grounded',
            'accounting_workflow_partial'=>'Workflow حسابداری با نتیجه جزئی',
            'accounting_workflow_blocked'=>'Workflow حسابداری مسدودشده',
            'accounting_action_proposal'=>'Proposal اقدام حسابداری',
            'accounting_action_noop'=>'اقدام حسابداری؛ شرط برقرار نبود',
            'accounting_action_blocked'=>'اقدام حسابداری مسدودشده',
            'accounting_action_rejected'=>'اقدام حسابداری ردشده',
            'guarded_sales_invoice_proposal'=>'Proposal فاکتور فروش',
            'guarded_sales_invoice_blocked'=>'فاکتور فروش مسدودشده',
            'guarded_purchase_invoice_proposal'=>'Proposal فاکتور خرید',
            'guarded_purchase_invoice_blocked'=>'فاکتور خرید مسدودشده',
            'guarded_check_proposal'=>'Proposal چک',
            'guarded_check_blocked'=>'عملیات چک مسدودشده',
            'treasury_check_read'=>'گزارش Grounded چک‌ها',
            'treasury_check_read_blocked'=>'گزارش چک‌ها مسدودشده',
            'inventory_warehouses_read'=>'فهرست Grounded انبارها',
            'inventory_position_read'=>'وضعیت Grounded موجودی',
            'inventory_replenishment_read'=>'ریسک تأمین و نقطه سفارش',
            'procurement_pipeline_read'=>'جریان خرید و ورودی مورد انتظار',
            'guarded_inventory_receipt_proposal'=>'Proposal رسید انبار','trade_case_read'=>'وضعیت Grounded بازرگانی','trade_landed_cost_read'=>'Landed Cost Grounded','trade_risk_read'=>'ریسک بازرگانی Grounded','guarded_trade_case_proposal'=>'Proposal پرونده بازرگانی','guarded_trade_case_blocked'=>'پرونده بازرگانی مسدودشده','guarded_trade_shipment_proposal'=>'Proposal حمل','guarded_trade_shipment_blocked'=>'حمل مسدودشده','guarded_trade_cost_proposal'=>'Proposal هزینه بازرگانی','guarded_trade_cost_blocked'=>'هزینه بازرگانی مسدودشده','sales_fulfillment_read'=>'تأمین و تحویل فروش Grounded','sales_margin_read'=>'حاشیه سود فروش Grounded','trade_manager_brief_read'=>'Manager Brief تجاری Grounded','crm_customer_360_read'=>'Customer 360 Grounded','crm_pipeline_read'=>'Pipeline فروش CRM Grounded','crm_followup_read'=>'پیگیری‌های CRM Grounded','guarded_crm_activity_proposal'=>'Proposal پیگیری CRM','guarded_crm_activity_blocked'=>'پیگیری CRM مسدودشده','guarded_crm_opportunity_proposal'=>'Proposal فرصت فروش CRM','guarded_crm_opportunity_blocked'=>'فرصت فروش CRM مسدودشده','guarded_sales_reservation_proposal'=>'Proposal رزرو فروش','guarded_sales_reservation_blocked'=>'رزرو فروش مسدودشده','guarded_sales_delivery_proposal'=>'Proposal تحویل فروش','guarded_sales_delivery_blocked'=>'تحویل فروش مسدودشده',
            'guarded_inventory_receipt_blocked'=>'رسید انبار مسدودشده',
            'financial_intelligence'=>'هوشمندی مالی',
            'financial_intelligence_blocked'=>'هوشمندی مالی مسدودشده',
            'forecast_risk_anomaly'=>'پیش‌بینی، ریسک و ناهنجاری',
            'forecast_risk_blocked'=>'پیش‌بینی مسدودشده',
            'proactive_accounting'=>'پایش پیش‌دستانه حسابداری',
            'proactive_accounting_no_action'=>'پایش پیش‌دستانه؛ اقدام مهمی نبود',
            'proactive_accounting_blocked'=>'پایش پیش‌دستانه مسدودشده',
            'adaptive_cache_read'=>'خواندن تطبیقی از Plan معتبر',
            'adaptive_llm_read'=>'خواندن تطبیقی با Planner',
        ];
        if($mode!=='')$parts[]='مسیر: '.($modeLabels[$mode]??$mode);

        $model=(string)($meta['model']??'');
        if($model!=='')$parts[]='مدل: '.($model==='none'?'بدون LLM':$model);

        $toolsUsed=AiRepository::safeToolNames($meta['tools_used']??[]);
        $toolsAttempted=AiRepository::safeToolNames($meta['tools_attempted']??[]);
        if($toolsAttempted){
            $same=count($toolsAttempted)===count($toolsUsed) && !array_diff($toolsAttempted,$toolsUsed);
            if($same)$parts[]='ابزارها: '.implode('، ',$toolsAttempted);
            else{
                $parts[]='ابزارهای تلاش‌شده: '.implode('، ',$toolsAttempted);
                if($toolsUsed)$parts[]='ابزارهای موفق: '.implode('، ',$toolsUsed);
            }
        }elseif($toolsUsed)$parts[]='ابزارهای موفق: '.implode('، ',$toolsUsed);

        if(isset($m['first_chunk_seconds'])&&is_numeric($m['first_chunk_seconds']))$parts[]='اولین خروجی: '.number_format((float)$m['first_chunk_seconds'],1).'s';
        if(isset($m['elapsed_seconds'])&&is_numeric($m['elapsed_seconds']))$parts[]='زمان مدل: '.number_format((float)$m['elapsed_seconds'],1).'s';

        $pc=(float)($m['prompt_eval_count']??0);
        $pd=(float)($m['prompt_eval_duration']??0);
        if($pc>0&&$pd>0)$parts[]='Prompt: '.number_format($pc/($pd/1000000000),1).' tok/s';

        $ec=(float)($m['eval_count']??0);
        $ed=(float)($m['eval_duration']??0);
        if($ec>0&&$ed>0)$parts[]='Generation: '.number_format($ec/($ed/1000000000),1).' tok/s';

        $hard=(array)($meta['commercial_hardening']??[]);
        if(isset($hard['end_to_end_seconds'])&&is_numeric($hard['end_to_end_seconds']))$parts[]='زمان کل: '.number_format((float)$hard['end_to_end_seconds'],1).'s';
        if(!empty($hard['latency_status']))$parts[]='بودجه زمان: '.($hard['latency_status']==='within_budget'?'پاس':'بیش‌ازحد');
        $riskLabels=['low'=>'کم','medium'=>'متوسط','high'=>'بالا'];$risk=(string)($hard['risk_class']??'');
        if($risk!=='')$parts[]='ریسک مسیر: '.($riskLabels[$risk]??$risk);

        return $parts?'<div class="muted" style="margin-top:10px">'.h(implode(' • ',$parts)).'</div>':'';
    }

    private static function proposalCard(array $p): void
    {
        $args=json_decode((string)$p['arguments_json'],true)?:[];$risk=(string)$p['risk_level'];$riskLabels=['low'=>'کم','medium'=>'متوسط','high'=>'بالا'];$statusLabels=['proposed'=>'منتظر تایید انسانی','approved'=>'تاییدشده','executed'=>'اجراشده','rejected'=>'ردشده'];
        echo '<div class="ai-proposal"><div><span class="badge">ریسک '.h($riskLabels[$risk]??$risk).'</span><b>Proposal #'.(int)$p['id'].' — '.h($p['summary']).'</b><small>وضعیت: '.h($statusLabels[$p['status']]??$p['status']).' • Tool: '.h($p['tool_name']).'</small></div><details><summary>پارامترهای پیشنهادی Grounded</summary><pre>'.h(json_encode($args,JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES)).'</pre></details>';
        if($p['status']==='proposed' && Tenant::can('ai.actions.approve'))echo '<div class="row-actions"><form method="post">'.csrf_field().'<input type="hidden" name="action" value="ai_approve_proposal"><input type="hidden" name="proposal_id" value="'.(int)$p['id'].'"><button class="btn tiny primary" onclick="return confirm(\'Proposal #'.(int)$p['id'].' با ریسک '.h($riskLabels[$risk]??$risk).' پس از تایید روی دیتابیس اجرا شود؟\')">تایید انسانی و اجرا</button></form><form method="post">'.csrf_field().'<input type="hidden" name="action" value="ai_reject_proposal"><input type="hidden" name="proposal_id" value="'.(int)$p['id'].'"><button class="btn tiny danger">رد Proposal</button></form></div>';else echo '<small>این Proposal قابل اجرا نیست یا مجوز تایید در دسترس نیست.</small>';
        echo '</div>';
    }

    private static function suggestions(): void
    {
        AiSuggestionEngine::refreshCurrentUser();$rows=AiRepository::suggestions();echo '<section class="card"><div class="section-title"><div><h2>Next Best Action</h2><p class="muted">پیشنهادهایی که از رفتار، سررسیدها و داده‌های مالی استخراج می‌شوند.</p></div></div>';
        foreach($rows as $r)echo '<article class="ai-suggestion"><div><b>'.h($r['title']).'</b><p>'.nl2br(h($r['body'])).'</p><small>'.h($r['company_name']??'').($r['score']!==null?' • score '.h($r['score']):'').'</small></div><form method="post">'.csrf_field().'<input type="hidden" name="action" value="ai_dismiss_suggestion"><input type="hidden" name="suggestion_id" value="'.(int)$r['id'].'"><button class="btn tiny">بستن</button></form></article>';
        if(!$rows)echo '<div class="acc-empty">پیشنهاد فعالی وجود ندارد.</div>';echo '</section>';
    }

    private static function engineSettings(): void
    {
        Tenant::requirePermission('ai.workers.manage');
        $choice=AiEnginePreferences::current();
        $engineMode=AiEnginePreferences::engineMode();
        echo '<section class="card"><h2>انتخاب موتور هوش مصنوعی</h2><p class="muted">حالت اجرا: <code>'.h($engineMode).'</code>. در <code>host_api</code> کلیدهای <code>GEMINI_API_KEY</code> / <code>XAI_API_KEY</code> فقط از محیط هاست خوانده می‌شوند (نه Git). Worker راه‌دور همچنان برای Ollama و ابزارهای سنگین پشتیبانی می‌شود.</p>';
        echo '<form method="post" class="grid-form compact">'.csrf_field().'<input type="hidden" name="action" value="ai_save_engine_settings">';
        $aiChoice=AiEnginePreferences::current();$aiModelList=AiEnginePreferences::models();
        $engineFields='<label>موتور هوش مصنوعی<select name="engine" data-ai-engine>';
        $engineLabels=['ollama'=>'Ollama محلی','gemini'=>'Gemini API','grok'=>'Grok (x.ai)','cursor'=>'Cursor Cloud'];
        foreach($engineLabels as $k=>$label){if(!isset($aiModelList[$k]))continue;$engineFields.='<option value="'.h($k).'"'.($aiChoice['provider']===$k?' selected':'').'>'.h($label).'</option>';}
        $engineFields.='</select></label><label>مدل<select name="model" data-ai-model>';
        foreach($aiModelList as $providerKey=>$modelNames)foreach($modelNames as $modelName)$engineFields.='<option data-engine="'.h($providerKey).'" value="'.h($modelName).'"'.($aiChoice['model']===$modelName?' selected':'').'>'.h($modelName).'</option>';
        $engineFields.='</select></label>';
        echo $engineFields.'<button class="btn primary" type="submit">ذخیره موتور پیش‌فرض</button></form>';
        echo '<p class="muted">Gemini → llm.gemini؛ Grok → llm.grok؛ Cursor → llm.cursor؛ Ollama → llm.</p></section>';

        $mcp=McpFacade::policySummary();
        $qual=AiProviderQualification::current();
        $catalog=AiProviderQualification::discoveryCatalog();
        echo '<section class="card"><h2>کشف مدل و احراز اتصال (Provider Gateway)</h2>';
        echo '<p class="muted">هوک‌های discovery/qualification روی <code>engine/provider_gateway.py</code> هستند؛ این صفحه فقط گزارش امن (بدون کلید) را نشان می‌دهد. MCP به‌صورت پیش‌فرض خاموش است.</p>';
        echo '<ul class="muted"><li>MCP enabled: <b>'.($mcp['enabled']?'yes':'no').'</b> (default off)</li>';
        echo '<li>MCP protocol: <code>'.h((string)$mcp['protocol_version']).'</code> / facade <code>'.h((string)$mcp['facade_version']).'</code></li>';
        echo '<li>Qualification status: <b>'.h((string)($qual['status']??'not_run')).'</b>';
        if(!empty($qual['updated_at']))echo ' • '.h((string)$qual['updated_at']);
        echo '</li></ul>';
        echo '<div class="table-wrap"><table><thead><tr><th>Provider</th><th>Configured models</th><th>Connection</th><th>Inference</th></tr></thead><tbody>';
        $providerRows=$qual['providers']??[];
        foreach($catalog as $pkey=>$meta){
            $row=is_array($providerRows[$pkey]??null)?$providerRows[$pkey]:[];
            $models=implode(', ',(array)($meta['configured_models']??[]));
            echo '<tr><td>'.h((string)$pkey).'</td><td>'.h($models).'</td><td>'.h((string)($row['connection']??'not_run')).'</td><td>'.h((string)($row['inference']??'not_run')).'</td></tr>';
        }
        echo '</tbody></table></div>';
        echo '<details><summary>وارد کردن گزارش gateway (JSON بدون secret)</summary>';
        echo '<form method="post" class="grid-form">'.csrf_field().'<input type="hidden" name="action" value="ai_save_provider_qualification">';
        echo '<textarea name="qualification_json" rows="8" placeholder=\'{"status":"passed","providers":{"ollama":{"connection":"ok","inference":"ok","models":["qwen3.5:0.8b"]}},"privacy":{"provider_strategy":"local_first","local_only_blocks_cloud":true}}\'></textarea>';
        echo '<button class="btn" type="submit">ذخیره گزارش احراز</button></form></details></section>';
        echo '<script src="assets/ai-engine-selector.js?v=1" defer></script>';
    }

    private static function workers(): void
    {
        Tenant::requirePermission('ai.workers.manage');$new=$_SESSION['ai_new_worker_token']??'';unset($_SESSION['ai_new_worker_token']);
        if($new)echo '<section class="card ai-token"><h2>توکن Worker — فقط همین بار</h2><code>'.h($new).'</code><p>این مقدار را در فایل تنظیمات Worker محلی قرار بده و داخل Git ذخیره نکن.</p></section>';
        echo '<section class="card"><div class="section-title"><h2>ساخت Worker Token</h2></div><form method="post" class="inline-form">'.csrf_field().'<input type="hidden" name="action" value="ai_create_worker_token"><input name="label" value="Local AI Worker" placeholder="نام توکن"><label>نوع Worker <select name="worker_type"><option value="ollama">Ollama محلی</option><option value="gemini">Gemini API</option><option value="grok">Grok (x.ai)</option><option value="cursor">Cursor Cloud</option><option value="gemini_cursor">Gemini + Cursor</option><option value="gemini_grok">Gemini + Grok</option><option value="cloud_all">Gemini + Grok + Cursor</option></select></label><button class="btn primary">ساخت توکن</button></form></section>';
        echo '<section class="card table-card"><div class="section-title"><h2>نودهای متصل</h2><span class="muted">هر سیستم Worker خودش را اجرا می‌کند؛ صف مرکزی کار را بین نودهای آنلاین تقسیم می‌کند.</span></div><div class="table-wrap"><table><thead><tr><th>نام</th><th>CPU</th><th>RAM</th><th>قابلیت‌ها</th><th>مدل‌ها</th><th>Job فعال</th><th>آخرین Heartbeat</th></tr></thead><tbody>';
        foreach(AiRepository::workers() as $w){$caps=json_decode($w['capabilities_json']??'[]',true)?:[];$models=json_decode($w['models_json']??'[]',true)?:[];echo '<tr><td><b>'.h($w['node_name']).'</b><small>'.h($w['os_name']).'</small></td><td>'.(int)$w['cpu_cores'].'<small>'.h($w['cpu_model']).'</small></td><td>'.number_format(((int)$w['ram_mb'])/1024,1).' GB</td><td>'.h(implode(', ',$caps)).'</td><td>'.h(implode(', ',$models)).'</td><td>'.(int)$w['current_jobs'].'</td><td>'.h($w['last_seen_at']).'</td></tr>';}
        echo '</tbody></table></div></section>';
        echo '<section class="card table-card"><h2>توکن‌ها</h2><div class="table-wrap"><table><thead><tr><th>عنوان</th><th>Prefix</th><th>قابلیت‌ها</th><th>آخرین استفاده</th><th>وضعیت</th></tr></thead><tbody>';foreach(AiRepository::workerTokens() as $t){echo '<tr><td>'.h($t['label']).'</td><td><code>'.h($t['token_prefix']).'…</code></td><td>'.h(implode(', ',json_decode($t['capabilities_json']??'[]',true)?:[])).'</td><td>'.h($t['last_used_at']).'</td><td>'.((int)$t['active']?'فعال':'غیرفعال');if((int)$t['active'])echo '<form method="post" class="inline-form" style="margin-top:6px">'.csrf_field().'<input type="hidden" name="action" value="ai_revoke_worker_token"><input type="hidden" name="token_id" value="'.(int)$t['id'].'"><button class="btn tiny danger" onclick="return confirm(\'دسترسی این Worker Token لغو شود؟\')">لغو دسترسی</button></form>';echo '</td></tr>';}echo '</tbody></table></div></section>';
    }

    private static function statusText(string $s): string{return match($s){'queued'=>'در صف؛ منتظر Worker آنلاین','leased'=>'به Worker اختصاص داده شد','running'=>'در حال پردازش','succeeded'=>'موفق','failed'=>'ناموفق',default=>$s};}
}
