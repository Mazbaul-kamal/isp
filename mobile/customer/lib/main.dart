import 'dart:async';
import 'package:flutter/material.dart';
import 'package:firebase_core/firebase_core.dart';
import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:share_plus/share_plus.dart';
import 'package:isp_mobile/app.dart';

void main()=>runApp(IspApp('customer',(api,home,refresh)=>CustomerHome(api,home,refresh)));

class CustomerHome extends StatefulWidget{
  const CustomerHome(this.a,this.home,this.refresh,{super.key});final Api a;final RowData home;final Future<void> Function() refresh;
  @override State<CustomerHome> createState()=>_CustomerState();
}
class _CustomerState extends State<CustomerHome>{
  Api get a=>widget.a;
  bool busyPush=false,subscribed=false;
  StreamSubscription<String>? tokens;
  StreamSubscription<RemoteMessage>? messages;
  bool get hasPush=>const bool.fromEnvironment('ISP_PUSH')&&widget.home['push']==true;
  @override void initState(){super.initState();if(hasPush)enablePush(prompt:false);}
  @override void dispose(){tokens?.cancel();messages?.cancel();super.dispose();}
  Future<void> register(String token)async{
    if(!mounted||a.token.isEmpty)return;
    await a.json('device',method:'PUT',data:{'registration':token,'locale':a.language});
  }
  Future<void> enablePush({bool prompt=true})async{
    if(busyPush)return;
    setState(()=>busyPush=true);
    try{
      if(Firebase.apps.isEmpty)await Firebase.initializeApp();
      final f=FirebaseMessaging.instance;
      final permission=prompt?await f.requestPermission():await f.getNotificationSettings();
      if(permission.authorizationStatus!=AuthorizationStatus.authorized&&permission.authorizationStatus!=AuthorizationStatus.provisional){
        if(prompt&&mounted)notice(context,a.t('সেটিংস থেকে নোটিফিকেশনের অনুমতি দিন।','Allow notifications in system settings.'));return;
      }
      final token=await f.getToken();
      if(token==null)throw ApiError('Token unavailable');
      await register(token);
      if(!mounted)return;
      tokens??=f.onTokenRefresh.listen((value)async{try{await register(value);}catch(_){if(mounted)setState(()=>subscribed=false);}});
      messages??=FirebaseMessaging.onMessage.listen((m){if(mounted){notice(context,m.notification?.body??a.t('নতুন আপডেট','New update'));widget.refresh();}});
      setState(()=>subscribed=true);
    }catch(e){if(prompt&&mounted)notice(context,a.t('নোটিফিকেশন চালু করা যায়নি। আবার চেষ্টা করুন।','Could not enable notifications. Please retry.'));}
    finally{if(mounted)setState(()=>busyPush=false);}
  }
  Future<void> invoices()async{
    await openPage(context,Records(a,a.t('আমার বিল','My invoices'),'invoices',(c,r,reload)=>ActionTile(Icons.picture_as_pdf_outlined,r['number'],()async{
      try{
        final box=c.findRenderObject() as RenderBox;
        final origin=box.localToGlobal(Offset.zero)&box.size;
        final response=await a.request('invoices/${r['id']}/pdf');
        await SharePlus.instance.share(ShareParams(files:[XFile.fromData(response.bodyBytes,mimeType:'application/pdf')],
          fileNameOverrides:['invoice-${r['id']}.pdf'],sharePositionOrigin:origin));
      }catch(e){if(c.mounted)notice(c,'$e');}
    },detail:'${label(a,r['status'])} · ${money(a,r['total'])}\n${a.t('বকেয়া','Due')} ${money(a,r['due'])} · PDF')));
  }
  Future<void> payment()async{
    final wallets=widget.home['wallets'] as Map;
    final result=await openPage<bool>(context,EntryPage(a,a.t('পেমেন্টের তথ্য জমা','Submit wallet payment'),[
      Entry('method',a.t('ওয়ালেট','Wallet'),options:{for(final e in wallets.entries)e.key:'${e.value['label']} · ${e.value['number']}'}),
      Entry('amount',a.t('পাঠানো টাকার পরিমাণ','Amount sent'),numeric:true),
      Entry('sender_number',a.t('যে নম্বর থেকে পাঠিয়েছেন','Sender mobile number')),
      Entry('trx_id',a.t('লেনদেন নম্বর','Transaction ID'))],(v)async{
        final r=await a.write('payments',v);return '${r['receipt_no']} · ${label(a,r['status'])}';
      },hint:a.t('ওয়ালেটে টাকা পাঠানোর পর তথ্য জমা দিন। অফিস মিলিয়ে দেখবে।','After sending the money, submit its details for office verification.')));
    if(result==true)await widget.refresh();
  }
  Future<void> newTicket()async{
    try{
      final cats=List<RowData>.from(await a.json('categories'));
      if(!mounted)return;
      if(cats.isEmpty){notice(context,a.t('অভিযোগের বিভাগ পাওয়া যায়নি।','No ticket categories available.'));return;}
      await openPage(context,EntryPage(a,a.t('নতুন অভিযোগ','New ticket'),[
        Entry('category_id',a.t('বিভাগ','Category'),options:{for(final r in cats)'${r['id']}':r['name']}),
        Entry('subject',a.t('বিষয়','Subject')),Entry('description',a.t('বিবরণ','Description'),required:false,extraLines:3)],
        (v)async{final r=await a.write('tickets',v);return '${r['number']} · ${label(a,r['status'])}';}));
    }catch(e){if(mounted)notice(context,'$e');}
  }
  Future<void> detail(BuildContext c,RowData row)async{
    try{
      final r=await a.json('tickets/${row['id']}');
      if(!c.mounted)return;
      final notes=[r['subject'],r['description'],label(a,r['status']),for(final v in r['replies'])v['note']??(v['status']!=null?label(a,v['status']):null)].whereType<String>().where((s)=>s.isNotEmpty).join('\n\n');
      if(['closed','resolved'].contains(r['status'])){
        await showDialog<void>(context:c,builder:(ctx)=>AlertDialog(title:Text(r['number']),content:SingleChildScrollView(child:Text(notes)),actions:[TextButton(onPressed:()=>Navigator.pop(ctx),child:Text(a.t('বন্ধ করুন','Close')))]));return;
      }
      await openPage(c,EntryPage(a,r['number'],[Entry('note',a.t('আপনার উত্তর','Your reply'),extraLines:3)],(v)async{
        await a.write('tickets/${r['id']}/reply',v);return a.t('উত্তর পাঠানো হয়েছে।','Reply sent.');},hint:notes));
    }catch(e){if(c.mounted)notice(c,'$e');}
  }
  @override Widget build(BuildContext c){
    final h=widget.home;final accounts=List<RowData>.from(h['accounts']);
    return Column(crossAxisAlignment:CrossAxisAlignment.stretch,children:[
      Text(h['name'],style:Theme.of(c).textTheme.headlineSmall),Text('${h['code']} · ${label(a,h['status'])}'),
      if(accounts.length>1)DropdownButton<int>(value:h['id'],items:accounts.map((r)=>DropdownMenuItem<int>(value:r['id'],child:Text(r['code']))).toList(),
        onChanged:(id)async{try{if(id==null||id==h['id'])return;final r=await a.json('account/$id',method:'POST');await a.signIn(r['token']);await widget.refresh();if(hasPush)await enablePush(prompt:false);}catch(e){if(c.mounted)notice(c,'$e');}}),
      const SizedBox(height:16),SummaryCard(a.t('বর্তমান বকেয়া','Outstanding balance'),money(a,h['due']),[h['package'],if(h['expiry']!=null)'${a.t('মেয়াদ','Expires')} ${h['expiry']}'].whereType<String>().join(' · ')),
      const SizedBox(height:12),ActionTile(Icons.receipt_long,a.t('বিল ও পিডিএফ','Invoices and PDFs'),invoices),
      if((h['wallets'] as dynamic).isNotEmpty)ActionTile(Icons.account_balance_wallet_outlined,a.t('ওয়ালেট পেমেন্ট জমা','Submit wallet payment'),payment),
      ActionTile(Icons.history,a.t('পেমেন্টের ইতিহাস','Payment history'),()=>openPage(c,Records(a,a.t('পেমেন্ট','Payments'),'payments',(ctx,r,reload)=>Card(child:ListTile(title:Text(r['receipt_no']??'—'),subtitle:Text('${label(a,r['method'])} · ${label(a,r['status'])}'),trailing:Text(money(a,r['amount']))))))),
      if(h['support']==true)...[ActionTile(Icons.support_agent,a.t('আমার অভিযোগ','My tickets'),()=>openPage(c,Records(a,a.t('অভিযোগ','Tickets'),'tickets',(ctx,r,reload)=>ActionTile(Icons.chat_outlined,r['subject'],()=>detail(ctx,r),detail:'${r['number']} · ${label(a,r['status'])}')))),ActionTile(Icons.add_comment_outlined,a.t('নতুন অভিযোগ','Open a ticket'),newTicket)],
      if(hasPush)OutlinedButton.icon(icon:const Icon(Icons.notifications_outlined),onPressed:busyPush||subscribed?null:()=>enablePush(),label:Text(subscribed?a.t('নোটিফিকেশন চালু আছে','Notifications enabled'):a.t('নোটিফিকেশন চালু করুন','Enable notifications')))
    ]);
  }
}
