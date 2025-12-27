import 'package:flutter/material.dart';
import '../core/api_client.dart';
import 'order_detail_page.dart';

class DataViewerPage extends StatefulWidget {
  const DataViewerPage({super.key});
  @override
  State<DataViewerPage> createState() => _DataViewerPageState();
}

class _DataViewerPageState extends State<DataViewerPage> with SingleTickerProviderStateMixin {
  late TabController _tab;
  bool _loading = true;
  String? _error;

  List<dynamic> _products = [];
  List<dynamic> _orders = [];
  List<dynamic> _customers = [];

  String _role = '';
  int _customerId = 0;

  @override
  void initState() {
    super.initState();
    _tab = TabController(length: 3, vsync: this);
    _loadAll();
  }

  @override
  void dispose() {
    _tab.dispose();
    super.dispose();
  }

  Future<void> _loadAll() async {
    setState(() { _loading = true; _error = null; });

    try {
      final me = await ApiClient.me();
      final c = me['customer'] as Map<String, dynamic>;
      _role = (c['role'] ?? '').toString();
      _customerId = (c['id'] ?? 0) as int;

      _products = await ApiClient.getList('/api/products');

      if (_role == 'admin') {
        _orders = await ApiClient.getList('/api/orders');
        _customers = await ApiClient.getList('/api/customers');
      } else {
        _orders = await ApiClient.getList('/api/customers/$_customerId/orders');
        _customers = [];
      }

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
    return Scaffold(
      appBar: AppBar(
        title: const Text('Database Viewer'),
        bottom: TabBar(
          controller: _tab,
          tabs: const [Tab(text: 'Products'), Tab(text: 'Orders'), Tab(text: 'Customers')],
        ),
        actions: [IconButton(onPressed: _loadAll, icon: const Icon(Icons.refresh))],
      ),
      body: _loading
          ? const Center(child: CircularProgressIndicator())
          : _error != null
          ? Padding(
        padding: const EdgeInsets.all(16),
        child: Text('Error: $_error', style: const TextStyle(color: Colors.red)),
      )
          : TabBarView(
        controller: _tab,
        children: [
          _buildProducts(),
          _buildOrders(),
          _buildCustomers(),
        ],
      ),
    );
  }

  Widget _buildProducts() {
    if (_products.isEmpty) return const Center(child: Text('No products'));
    return ListView.separated(
      itemCount: _products.length,
      separatorBuilder: (_, __) => const Divider(height: 1),
      itemBuilder: (_, i) {
        final p = _products[i] as Map<String, dynamic>;
        return ListTile(
          title: Text('${p['name'] ?? ''}'),
          subtitle: Text('Price: ${p['price']} | Stock: ${p['stock']} | Cat: ${p['category']}'),
        );
      },
    );
  }

  Widget _buildOrders() {
    if (_orders.isEmpty) return const Center(child: Text('No orders'));
    return ListView.separated(
      itemCount: _orders.length,
      separatorBuilder: (_, __) => const Divider(height: 1),
      itemBuilder: (_, i) {
        final o = _orders[i] as Map<String, dynamic>;
        return ListTile(
          title: Text('Order: ${o['order_number'] ?? o['id']}'),
          subtitle: Text('Status: ${o['status']} | Total: ${o['total']}'),
          onTap: () {
            final id = o['id'];
            if (id == null) return;
            Navigator.push(context, MaterialPageRoute(builder: (_) => OrderDetailPage(orderId: id.toString())));
          },
        );
      },
    );
  }

  Widget _buildCustomers() {
    if (_role != 'admin') return const Center(child: Text('Customers: Admin only'));
    if (_customers.isEmpty) return const Center(child: Text('No customers'));
    return ListView.separated(
      itemCount: _customers.length,
      separatorBuilder: (_, __) => const Divider(height: 1),
      itemBuilder: (_, i) {
        final c = _customers[i] as Map<String, dynamic>;
        return ListTile(
          title: Text('${c['full_name'] ?? ''}'),
          subtitle: Text('${c['email'] ?? ''} | city: ${c['city'] ?? ''}'),
        );
      },
    );
  }
}
