import 'package:flutter/material.dart';
import '../core/api_client.dart';

class OrderDetailPage extends StatefulWidget {
  final String orderId;
  const OrderDetailPage({super.key, required this.orderId});

  @override
  State<OrderDetailPage> createState() => _OrderDetailPageState();
}

class _OrderDetailPageState extends State<OrderDetailPage> {
  bool _loading = true;
  String? _error;
  Map<String, dynamic>? _data;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() { _loading = true; _error = null; });
    try {
      final resp = await ApiClient.getOrderDetail(widget.orderId);
      // backend có thể trả {data:{...}} hoặc trực tiếp
      _data = (resp['data'] is Map<String, dynamic>) ? Map<String, dynamic>.from(resp['data']) : resp;
      setState(() => _loading = false);
    } catch (e) {
      setState(() {
        _error = e.toString().replaceFirst('Exception: ', '');
        _loading = false;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    final items = (_data?['order_items'] ?? _data?['items']) as dynamic;

    return Scaffold(
      appBar: AppBar(
        title: Text('Order ${widget.orderId}'),
        actions: [IconButton(onPressed: _load, icon: const Icon(Icons.refresh))],
      ),
      body: _loading
          ? const Center(child: CircularProgressIndicator())
          : _error != null
          ? Padding(
        padding: const EdgeInsets.all(16),
        child: Text('Error: $_error', style: const TextStyle(color: Colors.red)),
      )
          : Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text('Order Number: ${_data?['order_number'] ?? ''}'),
            Text('Status: ${_data?['status'] ?? ''}'),
            Text('Total: ${_data?['total'] ?? ''}'),
            const SizedBox(height: 12),
            const Text('Order Items:', style: TextStyle(fontWeight: FontWeight.bold)),
            const SizedBox(height: 8),
            Expanded(
              child: (items is List)
                  ? ListView.separated(
                itemCount: items.length,
                separatorBuilder: (_, __) => const Divider(height: 1),
                itemBuilder: (_, i) {
                  final it = items[i] as Map<String, dynamic>;
                  final product = it['product'];
                  final productName = (product is Map) ? product['name'] : null;
                  return ListTile(
                    title: Text(productName?.toString() ?? 'product_id: ${it['product_id']}'),
                    subtitle: Text('Qty: ${it['quantity']} | Price: ${it['price']}'),
                  );
                },
              )
                  : const Text('No order_items in response.'),
            ),
          ],
        ),
      ),
    );
  }
}
