import 'package:flutter/material.dart';
import 'package:image_picker/image_picker.dart';
import 'package:isp_mobile/app.dart';

void main()=>runApp(IspApp('field',(api,home,refresh)=>FieldHome(api,home,refresh)));

class FieldHome extends StatelessWidget {
  const FieldHome(this.a,this.home,this.refresh,{super.key});
  final Api a;final RowData home;final Future<void> Function() refresh;
  Future<void> dues(BuildContext c)async{
    await openPage(c,Records(a,a.t('বকেয়া তালিকা','Dues'),'dues',(context,s,reload)=>ActionTile(Icons.person_outline,s['name'],() async{
      final result=await openPage<bool>(context,EntryPage(a,a.t('আদায় নথিভুক্ত করুন','Record collection'),[
        Entry('amount',a.t('আদায়ের পরিমাণ','Amount received'),numeric:true,initial:'${s['due']}'),
        Entry('method',a.t('পদ্ধতি','Method'),options:{'cash':a.t('নগদ','Cash'),'bkash':'bKash','nagad':'Nagad','bank':a.t('ব্যাংক','Bank'),'rocket':'Rocket'}),
        Entry('trx_id',a.t('লেনদেন নম্বর (ওয়ালেটের জন্য)','Transaction ID (for wallet)'),required:false),
      ],(v) async {final p=await a.write('collect/${s['id']}',v);return '${p['receipt_no']} · ${label(a,p['status'])}';},hint:'${s['code']} · ${s['name']}\n${a.t('বকেয়া','Due')} ${money(a,s['due'])}'));
      if(result==true)reload();
    },detail:'${s['code']} · ${money(a,s['due'])}'),search:true));
    await refresh();
  }
  Future<void> receipts(BuildContext c)async{
    await openPage(c,Records(a,a.t('আদায়ের রসিদ','Collection receipts'),'receipts',(context,p,reload)=>Card(child:ListTile(
      title:Text('${p['receipt_no']} · ${money(a,p['amount'])}'),subtitle:Text('${label(a,p['method'])} · ${label(a,p['status'])}'),
      trailing:p['status']=='verified'?IconButton(icon:const Icon(Icons.sms_outlined),tooltip:a.t('রসিদ এসএমএস','Send receipt SMS'),onPressed:()=>openPage(context,EntryPage(a,a.t('রসিদ এসএমএস','Send receipt SMS'),const [],(v)async{await a.write('receipts/${p['id']}/sms',v);return a.t('এসএমএস পাঠানোর অনুরোধ গৃহীত হয়েছে।','Receipt SMS queued.');},hint:'${p['receipt_no']} · ${money(a,p['amount'])}'))):null))));
  }
  Future<void> tickets(BuildContext c)async{
    await openPage(c,Records(a,a.t('আমার টিকিট','Assigned tickets'),'tickets',(context,row,reload)=>ActionTile(Icons.build_outlined,row['subject'],()async{if(await openPage<bool>(context,TicketProgress(a,row))==true)reload();},detail:'${row['number']} · ${label(a,row['status'])}')));
  }
  @override Widget build(BuildContext c){final roles=home['roles'] as List;
    return Column(crossAxisAlignment:CrossAxisAlignment.stretch,children:[
      Text(a.t('মাঠকর্মীর প্যানেল','Field operations'),style:Theme.of(c).textTheme.headlineSmall),const SizedBox(height:12),
      if(roles.contains('collector'))...[
        SummaryCard(a.t('হাতে থাকা নগদ','Cash in hand'),money(a,home['cash']['amount']),home['name']),
        const SizedBox(height:12),
        ActionTile(Icons.payments_outlined,a.t('বকেয়া ও আদায়','Dues and collections'),()=>dues(c)),
        ActionTile(Icons.receipt_long_outlined,a.t('রসিদ ও এসএমএস','Receipts and SMS'),()=>receipts(c)),
        if(home['cash']['count']>0)ActionTile(Icons.account_balance_outlined,a.t('অফিসে নগদ জমা','Submit cash to office'),()async{
          final result=await openPage<bool>(c,EntryPage(a,a.t('নগদ জমা','Submit cash'),[Entry('note',a.t('মন্তব্য','Note'),required:false)],(v)async{final r=await a.write('submit',v);return '${r['number']} · ${money(a,r['amount'])}';},hint:'${a.t('জমার জন্য হাতে থাকা নগদ','Cash awaiting handover')}: ${money(a,home['cash']['amount'])}'));
          if(result==true)await refresh();
        })],
      if(roles.contains('technician'))...[
        if(!roles.contains('collector'))SummaryCard(a.t('টেকনিশিয়ান','Technician'),home['name'],a.t('আপনার বরাদ্দকৃত কাজ','Your assigned work')),
        const SizedBox(height:12),ActionTile(Icons.engineering_outlined,a.t('আমার টিকিট','Assigned tickets'),()=>tickets(c))],
    ]);
  }
}

class TicketProgress extends StatefulWidget{
  const TicketProgress(this.a,this.row,{super.key});final Api a;final RowData row;
  @override State<TicketProgress> createState()=>_ProgressState();
}
class _ProgressState extends State<TicketProgress>{
  XFile? photo;
  Future<void> pick(ImageSource source)async{
    try{final file=await ImagePicker().pickImage(source:source,maxWidth:1800,maxHeight:1800,imageQuality:78);
      if(file==null)return;
      if(await file.length()>5*1024*1024)throw ApiError(widget.a.t('ছবি ৫ এমবির মধ্যে হতে হবে।','Choose an image under 5 MB.'));
      if(mounted)setState(()=>photo=file);
    }catch(e){if(mounted)notice(context,widget.a.t('ছবি খোলা যায়নি। অনুমতি ও ফাইলের আকার দেখুন।','Could not open photo. Check permission and file size.'));}
  }
  @override Widget build(BuildContext c){final a=widget.a;final row=widget.row;final subscriber=row['subscriber'];
    return EntryPage(a,row['number'],[Entry('status',a.t('কাজের অবস্থা','Work status'),options:{for(final s in ['in_progress','on_hold','resolved'])s:label(a,s)}),
      Entry('note',a.t('কাজের বিবরণ','Work note'),extraLines:3)],
      (v)async{await a.json('tickets/${row['id']}/progress',method:'POST',data:v,photo:await photo?.readAsBytes(),filename:photo?.name);return a.t('টিকিট আপডেট হয়েছে।','Ticket updated.');},
      hint:[row['subject'],row['description'],subscriber?['name'],subscriber?['address']].whereType<String>().where((s)=>s.isNotEmpty).join('\n'),
      extra:Column(crossAxisAlignment:CrossAxisAlignment.start,children:[Wrap(spacing:8,children:[
        OutlinedButton.icon(icon:const Icon(Icons.camera_alt_outlined),onPressed:()=>pick(ImageSource.camera),label:Text(a.t('ক্যামেরা','Camera'))),
        OutlinedButton.icon(icon:const Icon(Icons.photo_outlined),onPressed:()=>pick(ImageSource.gallery),label:Text(a.t('গ্যালারি','Gallery')))]),
        if(photo!=null)ListTile(title:Text(photo!.name),trailing:IconButton(tooltip:a.t('ছবি সরান','Remove photo'),icon:const Icon(Icons.close),onPressed:()=>setState(()=>photo=null)))]));
  }
}
