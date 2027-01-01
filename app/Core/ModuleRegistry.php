<?php
final class ModuleRegistry
{
    public const VERSION='10.24.0-rc1';
    private static array $cache=[];

    public static function definitions(): array
    {
        return [
            'core_workbench'=>[
                'title'=>'محیط کاری و ابزارهای پایه','description'=>'تقویم، برنامه روزانه/ماهانه، کانبان، شرکت‌ها، سامانه‌ها، نوت، دفترچه تلفن و فایل‌ها.',
                'stage'=>'legacy','implemented'=>true,'default_enabled'=>true,'locked'=>true,'depends'=>[],
                'pages'=>['dashboard','monthly','daily','kanban','companies','systems','phonebook','notes','library','custom_fields','choices'],
            ],
            'finance'=>[
                'title'=>'مالی و حسابداری','description'=>'هسته مالی، خرید، فروش، رزرو/تحویل، حاشیه سود، اسناد حسابداری، خزانه، گزارش و قابلیت‌های مالی AI.',
                'stage'=>'pilot','implemented'=>true,'default_enabled'=>true,'locked'=>false,'depends'=>[],
                'pages'=>['industrial'],
            ],
            'ai'=>[
                'title'=>'هوش مصنوعی و Agent','description'=>'دستیار، Jobها، تحلیل، پیش‌بینی، Proposal/Approval و اتوماسیون هوشمند.',
                'stage'=>'pilot','implemented'=>true,'default_enabled'=>true,'locked'=>false,'depends'=>['finance'],
                'pages'=>['ai'],
            ],
            'inventory'=>[
                'title'=>'انبار و موجودی','description'=>'رسید خرید، Stock Ledger، موجودی، رزرو، Available و Reorder Intelligence.',
                'stage'=>'pilot','implemented'=>true,'default_enabled'=>true,'locked'=>false,'depends'=>[], 'pages'=>['inventory'],
            ],
            'procurement'=>[
                'title'=>'تأمین و خرید','description'=>'جریان اسناد خرید، Expected Inbound، دریافت و Replenishment Intelligence.',
                'stage'=>'pilot','implemented'=>true,'default_enabled'=>true,'locked'=>false,'depends'=>['inventory'], 'pages'=>['procurement','trading_cockpit'],
            ],
            'p2p'=>[
                'title'=>'تطبیق سه‌طرفه خرید و فاکتور تأمین‌کننده',
                'description'=>'تطبیق سه‌طرفه Fail-Closed + هسته AP + پرداخت/تخصیص تأمین‌کننده (نقد/حواله؛ بدون ادعای صیاد).',
                'stage'=>'pilot','implemented'=>true,'default_enabled'=>false,'locked'=>false,
                'depends'=>['procurement','finance'],'pages'=>['p2p'],
            ],
            'crm'=>[
                'title'=>'CRM و فروش','description'=>'Customer 360، Contact، Opportunity، Pipeline، Activity و پیگیری فروش روی طرف‌حساب‌های واقعی.',
                'stage'=>'pilot','implemented'=>true,'default_enabled'=>true,'locked'=>false,'depends'=>['finance'], 'pages'=>['crm'],
            ],
            'trade'=>[
                'title'=>'بازرگانی و لجستیک','description'=>'Trade Case، Shipment، ETA، گمرک، Estimated/Actual Landed Cost و Trade Risk.',
                'stage'=>'pilot','implemented'=>true,'default_enabled'=>true,'locked'=>false,'depends'=>['inventory','procurement'], 'pages'=>['trade'],
            ],
            'production'=>[
                'title'=>'تولید','description'=>'BOM، دستور تولید، مصرف، رسید تولید، بهای تمام‌شده و MRP-lite.',
                'stage'=>'pilot','implemented'=>true,'default_enabled'=>false,'locked'=>false,'depends'=>['inventory'], 'pages'=>['production','manufacturing_cockpit'],
            ],
            'projects'=>[
                'title'=>'مدیریت پروژه','description'=>'پروژه‌های مشترک با حسابداری، وظیفه و ثبت زمان؛ بدون محاسبه سود حسابداری.',
                'stage'=>'pilot','implemented'=>true,'default_enabled'=>false,'locked'=>false,'depends'=>[], 'pages'=>['projects'],
            ],
            'hr'=>[
                'title'=>'منابع انسانی','description'=>'پرونده کارکنان، حضور و درخواست مرخصی؛ حقوق و دستمزد قانونی هنوز فعال نیست.',
                'stage'=>'pilot','implemented'=>true,'default_enabled'=>false,'locked'=>false,'depends'=>[], 'pages'=>['hr'],
            ],
            'service'=>[
                'title'=>'خدمات و پشتیبانی','description'=>'تیکت مشتری، مسئول رسیدگی، اولویت، وضعیت و سررسید.',
                'stage'=>'pilot','implemented'=>true,'default_enabled'=>false,'locked'=>false,'depends'=>['crm'], 'pages'=>['service'],
            ],
            'pos'=>[
                'title'=>'صندوق و نقطه فروش','description'=>'صندوق، پیش‌سبد فروش و اقلام پیشنهادی؛ بدون ثبت قطعی فاکتور/پرداخت/موجودی.',
                'stage'=>'pilot','implemented'=>true,'default_enabled'=>false,'locked'=>false,'depends'=>['finance','inventory'], 'pages'=>['pos'],
            ],
            'assets'=>[
                'title'=>'دارایی‌های ثابت','description'=>'ثبت و نگهداری شناسنامه دارایی‌ها؛ بدون ثبت استهلاک حسابداری.',
                'stage'=>'pilot','implemented'=>true,'default_enabled'=>false,'locked'=>false,'depends'=>['finance'], 'pages'=>['assets'],
            ],
            'expenses'=>[
                'title'=>'درخواست هزینه','description'=>'درخواست و تأیید هزینه کارکنان؛ بدون پرداخت یا ثبت سند حسابداری.',
                'stage'=>'pilot','implemented'=>true,'default_enabled'=>false,'locked'=>false,'depends'=>['hr','finance'], 'pages'=>['expenses'],
            ],
            'operations'=>[
                'title'=>'مرکز عملیات مدیریتی','description'=>'پیگیری وظایف معوق، خدمات، درخواست‌ها، سبد فروش و کارکنان بر مبنای داده واقعی شرکت.',
                'stage'=>'pilot','implemented'=>true,'default_enabled'=>false,'locked'=>false,'depends'=>[], 'pages'=>['operations'],
            ],
            'workflows'=>[
                'title'=>'طراحی و اجرای فرآیندهای کاری','description'=>'تعریف مراحل تأیید، تخصیص مسئول، سررسید، سوابق و پرونده‌های وابسته به اسناد واقعی؛ بدون ثبت خودکار سند مالی.',
                'stage'=>'pilot','implemented'=>true,'default_enabled'=>false,'locked'=>false,'depends'=>[], 'pages'=>['workflows'],
            ],
            'enterprise_commerce'=>[
                'title'=>'فروش پیشرفته و تجاری','description'=>'مجموعه عملیاتی 6 زیربخش رکوردمحور؛ بدون ثبت قطعی مالی یا انبار.',
                'stage'=>'pilot','implemented'=>true,'default_enabled'=>false,'locked'=>false,'depends'=>['crm'], 'pages'=>['enterprise_sales'],
            ],
            'enterprise_warehouse'=>[
                'title'=>'انبارداری و WMS','description'=>'مجموعه عملیاتی 6 زیربخش رکوردمحور؛ بدون ثبت قطعی مالی یا انبار.',
                'stage'=>'pilot','implemented'=>true,'default_enabled'=>false,'locked'=>false,'depends'=>['inventory'], 'pages'=>['enterprise_wms'],
            ],
            'enterprise_factory'=>[
                'title'=>'تولید، کیفیت، نگهداری','description'=>'مجموعه عملیاتی 5 زیربخش رکوردمحور؛ بدون ثبت قطعی مالی یا انبار.',
                'stage'=>'pilot','implemented'=>true,'default_enabled'=>false,'locked'=>false,'depends'=>['production'], 'pages'=>['enterprise_factory'],
            ],
            'enterprise_people'=>[
                'title'=>'منابع انسانی پیشرفته','description'=>'مجموعه عملیاتی 6 زیربخش رکوردمحور؛ بدون ثبت قطعی مالی یا انبار.',
                'stage'=>'pilot','implemented'=>true,'default_enabled'=>false,'locked'=>false,'depends'=>['hr'], 'pages'=>['enterprise_people'],
            ],
            'enterprise_service'=>[
                'title'=>'خدمات در محل و تعمیر','description'=>'مجموعه عملیاتی 4 زیربخش رکوردمحور؛ بدون ثبت قطعی مالی یا انبار.',
                'stage'=>'pilot','implemented'=>true,'default_enabled'=>false,'locked'=>false,'depends'=>['service'], 'pages'=>['enterprise_service_plus'],
            ],
            'enterprise_growth'=>[
                'title'=>'بازاریابی، رویداد و نظرسنجی','description'=>'مجموعه عملیاتی 5 زیربخش رکوردمحور؛ بدون ثبت قطعی مالی یا انبار.',
                'stage'=>'pilot','implemented'=>true,'default_enabled'=>false,'locked'=>false,'depends'=>['crm'], 'pages'=>['enterprise_growth'],
            ],
            'enterprise_knowledge'=>[
                'title'=>'اسناد، قرارداد و دانش','description'=>'مجموعه عملیاتی 4 زیربخش رکوردمحور؛ بدون ثبت قطعی مالی یا انبار.',
                'stage'=>'pilot','implemented'=>true,'default_enabled'=>false,'locked'=>false,'depends'=>['operations'], 'pages'=>['enterprise_knowledge'],
            ],
            'enterprise_governance'=>[
                'title'=>'ناوگان، پایداری و پذیرش','description'=>'مجموعه عملیاتی 3 زیربخش رکوردمحور؛ بدون ثبت قطعی مالی یا انبار.',
                'stage'=>'pilot','implemented'=>true,'default_enabled'=>false,'locked'=>false,'depends'=>['operations'], 'pages'=>['enterprise_governance'],
            ],
            'marketing'=>[
                'title'=>'بازاریابی و محتوا','description'=>'Campaign، Segment، Content/Social Agent و Lead Capture.',
                'stage'=>'planned','implemented'=>false,'default_enabled'=>false,'locked'=>false,'depends'=>['crm'], 'pages'=>[],
            ],
            'administration'=>[
                'title'=>'مدیریت و زیرساخت','description'=>'کاربران، اشتراک داده، عملکرد، تنظیمات و مدیریت پلتفرم.',
                'stage'=>'core','implemented'=>true,'default_enabled'=>true,'locked'=>true,'depends'=>[],
                'pages'=>['modules','shares','access','performance','settings','platform'],
            ],
        ];
    }

    public static function ensureSchema(): void
    {
        pdo()->exec("CREATE TABLE IF NOT EXISTS workspace_modules (
            workspace_id INT NOT NULL,
            module_key VARCHAR(80) NOT NULL,
            enabled TINYINT(1) NOT NULL DEFAULT 0,
            config_json JSON NULL,
            updated_by INT NULL,
            updated_at DATETIME NULL,
            PRIMARY KEY (workspace_id,module_key),
            INDEX idx_workspace_modules_enabled (workspace_id,enabled)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    public static function boot(): void
    {
        if(!\ExcelDev\Auth::check())return;
        self::seedWorkspace(Tenant::id());
    }

    private static function seedWorkspace(int $wid): void
    {
        if($wid<=0)return;
        $defs=self::definitions();
        $st=pdo()->prepare("INSERT IGNORE INTO workspace_modules (workspace_id,module_key,enabled,updated_at) VALUES (?,?,?,NOW())");
        foreach($defs as $key=>$def)$st->execute([$wid,$key,!empty($def['default_enabled'])?1:0]);
        // New default-enabled Pilot modules are enabled for untouched rows only.
        // An explicit admin toggle sets updated_by and is never overwritten here.
        $up=pdo()->prepare("UPDATE workspace_modules SET enabled=1,updated_at=NOW() WHERE workspace_id=? AND module_key=? AND updated_by IS NULL");
        foreach($defs as $key=>$def)if(!empty($def['implemented'])&&!empty($def['default_enabled']))$up->execute([$wid,$key]);
    }

    public static function enabled(string $key,?int $wid=null,array $trail=[]): bool
    {
        $defs=self::definitions();if(!isset($defs[$key]))return false;
        $wid=$wid??Tenant::id();if($wid<=0)return false;
        if(isset($trail[$key]))return false;$trail[$key]=true;
        $cacheKey=$wid.':'.$key;
        if(array_key_exists($cacheKey,self::$cache))$enabled=(bool)self::$cache[$cacheKey];
        else{
            if(Tenant::inServiceContext()){
                // Shell reads never seed workspace_modules; mirror the seeded outcome instead.
                $st=pdo()->prepare("SELECT enabled,updated_by FROM workspace_modules WHERE workspace_id=? AND module_key=? LIMIT 1");$st->execute([$wid,$key]);
                $row=$st->fetch();
                $enabled=$row?(bool)$row['enabled']:!empty($defs[$key]['default_enabled']);
                if($row&&$row['updated_by']===null&&!empty($defs[$key]['implemented'])&&!empty($defs[$key]['default_enabled']))$enabled=true;
            }else{
                self::seedWorkspace($wid);
                $st=pdo()->prepare("SELECT enabled FROM workspace_modules WHERE workspace_id=? AND module_key=? LIMIT 1");$st->execute([$wid,$key]);
                $raw=$st->fetchColumn();$enabled=$raw===false?!empty($defs[$key]['default_enabled']):(bool)$raw;
            }
            self::$cache[$cacheKey]=$enabled;
        }
        if(!$enabled)return false;
        foreach((array)($defs[$key]['depends']??[]) as $dep)if(!self::enabled((string)$dep,$wid,$trail))return false;
        return true;
    }

    public static function pageModule(string $page): ?string
    {
        foreach(self::definitions() as $key=>$def)if(in_array($page,(array)($def['pages']??[]),true))return $key;
        return null;
    }

    public static function pageEnabled(string $page): bool
    {
        $module=self::pageModule($page);return $module===null?true:self::enabled($module);
    }

    public static function states(?int $wid=null): array
    {
        $wid=$wid??Tenant::id();$out=[];
        foreach(self::definitions() as $key=>$def){
            $raw=false;
            if($wid>0){$st=pdo()->prepare("SELECT enabled FROM workspace_modules WHERE workspace_id=? AND module_key=? LIMIT 1");$st->execute([$wid,$key]);$v=$st->fetchColumn();$raw=$v===false?!empty($def['default_enabled']):(bool)$v;}
            $out[$key]=$def+['key'=>$key,'enabled_raw'=>$raw,'enabled_effective'=>self::enabled($key,$wid)];
        }
        return $out;
    }

    /** Read-only effective states for the shell; never seeds. */
    public static function shellStates(int $wid): array
    {
        $rows=[];
        $st=pdo()->prepare("SELECT module_key,enabled,updated_by FROM workspace_modules WHERE workspace_id=?");$st->execute([$wid]);
        foreach($st->fetchAll()?:[] as $r)$rows[$r['module_key']]=$r;
        $defs=self::definitions();$raw=[];
        foreach($defs as $key=>$def){
            $r=$rows[$key]??null;
            $raw[$key]=$r?(bool)$r['enabled']:!empty($def['default_enabled']);
            if($r&&$r['updated_by']===null&&!empty($def['implemented'])&&!empty($def['default_enabled']))$raw[$key]=true;
        }
        $eff=function(string $k,array $seen=[]) use(&$eff,$raw,$defs): bool {
            if(empty($raw[$k])||isset($seen[$k]))return false;$seen[$k]=true;
            foreach((array)($defs[$k]['depends']??[]) as $d)if(!$eff((string)$d,$seen))return false;
            return true;
        };
        $out=[];
        foreach($defs as $key=>$def)$out[$key]=['key'=>$key,'title'=>$def['title'],'description'=>$def['description'],'stage'=>$def['stage'],'implemented'=>(bool)$def['implemented'],'locked'=>(bool)$def['locked'],'depends'=>$def['depends'],'enabled_raw'=>$raw[$key],'enabled'=>$eff($key)];
        return $out;
    }

    public static function shellPlatformAdmin(): bool
    {
        if(!Tenant::inServiceContext()||Tenant::actorId()<1)return false;
        $st=pdo()->prepare("SELECT is_platform_admin FROM users WHERE id=? AND status='active' LIMIT 1");
        $st->execute([Tenant::actorId()]);
        return (int)$st->fetchColumn()===1;
    }

    public static function setEnabled(string $key,bool $enabled,bool $fromShell=false): void
    {
        if(!($fromShell?self::shellPlatformAdmin():Tenant::isPlatformAdmin()))throw new RuntimeException('مدیریت ماژول‌ها فقط برای مدیر کل پلتفرم مجاز است.');
        $defs=self::definitions();if(!isset($defs[$key]))throw new RuntimeException('ماژول نامعتبر است.');$def=$defs[$key];
        if(!empty($def['locked'])&&!$enabled)throw new RuntimeException('این ماژول زیرساختی قابل غیرفعال‌سازی نیست.');
        if($enabled&&!($def['implemented']??false))throw new RuntimeException('این ماژول هنوز وارد نسخه Pilot نشده است.');
        $wid=Tenant::id();self::seedWorkspace($wid);
        if($enabled){foreach((array)($def['depends']??[]) as $dep)if(!self::enabled((string)$dep,$wid))throw new RuntimeException('ابتدا ماژول وابسته «'.(self::definitions()[$dep]['title']??$dep).'» را فعال کنید.');}
        else{
            foreach(self::definitions() as $otherKey=>$other){
                if(in_array($key,(array)($other['depends']??[]),true)&&self::enabled($otherKey,$wid))throw new RuntimeException('ابتدا ماژول وابسته «'.$other['title'].'» را غیرفعال کنید.');
            }
        }
        pdo()->prepare("UPDATE workspace_modules SET enabled=?,updated_by=?,updated_at=NOW() WHERE workspace_id=? AND module_key=?")
            ->execute([$enabled?1:0,Tenant::actorId(),$wid,$key]);
        self::$cache=[];
        Audit::log('module.toggle','workspace_modules',0,($enabled?'فعال‌سازی ':'غیرفعال‌سازی ').$def['title'],null,['module_key'=>$key,'enabled'=>$enabled]);
    }
}
